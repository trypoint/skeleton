"""Run isolated HTTPS smoke tests with Nginx and PHP-CGI on Windows or Ubuntu."""

import http.client
import os
from pathlib import Path
import re
import secrets
import shutil
import socket
import ssl
import subprocess
import sys
import tempfile
import time
import urllib.parse
import zipfile


def port():
    with socket.socket() as listener:
        listener.bind(("127.0.0.1", 0))
        return listener.getsockname()[1]


def wait_for(port_number):
    for _ in range(100):
        try:
            with socket.create_connection(("127.0.0.1", port_number), timeout=0.1):
                return
        except OSError:
            time.sleep(0.05)
    raise RuntimeError("Server startup timed out.")


def request(conn, endpoint, form=None, **headers):
    if form is None:
        conn.request("GET", endpoint, headers=headers)
    else:
        headers["Content-Type"] = "application/x-www-form-urlencoded"
        conn.request("POST", endpoint, urllib.parse.urlencode(form), headers)
    response = conn.getresponse()
    return response.status, response.read().decode(), response.getheader("Set-Cookie")


def verify_archive(root, archive, openssl, nginx, cgi):
    tls_port, plain_port, worker = port(), port(), port()
    host = f"localhost:{tls_port}"
    locations = []
    credentials = {}
    for layout in ("configurable", "fixed"):
        parent = root / layout
        private = parent / "application"
        with zipfile.ZipFile(archive) as bundle:
            browser = "optional/point-installer/src/Installer.php" in bundle.namelist()
            bundle.extractall(private)
        public = private / "public" if layout == "configurable" else parent / "public_html"
        if layout == "fixed":
            shutil.copytree(private / "public", public)
        (private / ".env").write_text(f"APP_ENV=production\nAPP_URL=https://{host}\nAPP_KEY={secrets.token_hex(32)}\nWEB_ENABLED=true\nAPI_ENABLED=true\n")
        secret = secrets.token_hex(32)
        (private / "installer-authorization").write_text(f"{int(time.time()) + 180}:{secret}", encoding="ascii")
        (private / "storage").mkdir(exist_ok=True)
        credentials[layout] = (private, secret)
        locations.append(f"""
        location = /{layout}/install.php {{
          include fastcgi_params;
          fastcgi_param SCRIPT_FILENAME "{(public / 'install.php').as_posix()}";
          fastcgi_param DOCUMENT_ROOT "{public.as_posix()}";
          fastcgi_param HTTPS $https;
          fastcgi_param POINT_APP_ROOT "{private.as_posix()}";
          fastcgi_param POINT_INSTALL_SECRET "{secret}";
          fastcgi_pass 127.0.0.1:{worker};
          client_max_body_size 8k;
        }}""")
    cert = root / "cert.pem"
    key = root / "key.pem"
    subprocess.run([
        openssl, "req", "-x509", "-newkey", "rsa:2048", "-nodes", "-days", "1",
        "-config", str(root / "openssl.cnf"), "-subj", "/CN=localhost",
        "-addext", "subjectAltName=DNS:localhost",
        "-keyout", str(key), "-out", str(cert),
    ], check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    (root / "logs").mkdir()
    (root / "temp").mkdir()
    conf = root / "nginx.conf"
    stock = Path(nginx).resolve().parent / "conf/fastcgi_params"
    if os.name != "nt":
        stock = Path("/etc/nginx/fastcgi_params")
    # Set DOCUMENT_ROOT and HTTPS explicitly once, with no forwarded headers read by PHP.
    params = "\n".join(line for line in stock.read_text().splitlines()
                       if not re.search(r"fastcgi_param\s+(?:DOCUMENT_ROOT|HTTPS)\s", line))
    (root / "fastcgi_params").write_text(params)
    conf.write_text(f"""
    worker_processes 1;
    pid nginx.pid;
    error_log nginx.log;
    events {{ worker_connections 32; }}
    http {{
      access_log off;
      server {{
        listen 127.0.0.1:{tls_port} ssl;
        listen 127.0.0.1:{plain_port};
        server_name localhost;
        ssl_certificate "{cert.as_posix()}";
        ssl_certificate_key "{key.as_posix()}";
        {''.join(locations)}
        location / {{ return 404; }}
      }}
    }}
    """)
    with (root / "cgi.log").open("w") as logs, subprocess.Popen(
        [cgi, "-b", f"127.0.0.1:{worker}"],
        stdout=logs, stderr=logs, env=dict(os.environ, PHP_FCGI_CHILDREN="0"),
    ) as php:
        try:
            wait_for(worker)
            with subprocess.Popen(
                [nginx, "-p", root.as_posix() + "/", "-c", conf.name, "-g", "daemon off;"],
                cwd=root, stdout=logs, stderr=logs,
            ) as server:
                try:
                    wait_for(tls_port)
                    context = ssl.create_default_context(cafile=str(cert))
                    for layout, (private, secret) in credentials.items():
                        endpoint = f"/{layout}/install.php"
                        connection = http.client.HTTPConnection("localhost", plain_port, timeout=20)
                        assert request(connection, endpoint, Host=host, **{"X-Forwarded-Proto": "https"})[0] == 404
                        connection.close()
                        connection = http.client.HTTPSConnection("localhost", tls_port, context=context, timeout=20)
                        assert request(connection, endpoint, Host="wrong.example")[0] == 404
                        if not browser:
                            headers = {"Authorization": f"Bearer {secret}"}
                            assert request(connection, endpoint, {}, **headers)[0] == 200
                            assert (private / "storage/database/app.sqlite").is_file()
                            assert request(connection, endpoint, {}, **headers)[0] == 404
                            connection.close()
                            print(f"Validated HTTPS bearer setup: {layout}")
                            continue
                        status, body, cookie = request(connection, endpoint)
                        assert status == 200, (status, body)
                        assert all(flag in cookie.lower() for flag in ("secure", "httponly", "samesite=strict"))
                        csrf = re.search(r'name="csrf" value="([a-f0-9]+)"', body)[1]
                        assert request(connection, endpoint, {"secret": secret}, Cookie=cookie.split(";")[0])[0] == 403
                        status, body, cookie = request(
                            connection, endpoint, {"secret": secret, "csrf": csrf},
                            Cookie=cookie.split(";")[0], Origin=f"https://{host}",
                        )
                        assert status == 200, (status, body)
                        csrf = re.search(r'name="csrf" value="([a-f0-9]+)"', body)[1]
                        cookie = cookie.split(";")[0]
                        assert request(connection, endpoint, {
                            "action": "review", "csrf": csrf,
                        }, Cookie=cookie)[0] == 200
                        assert request(connection, endpoint, {"action": "install", "csrf": csrf}, Cookie=cookie)[0] == 200
                        assert (private / "storage/database/app.sqlite").is_file()
                        assert request(connection, endpoint, Cookie=cookie)[0] == 404
                        assert request(connection, "/.env")[0] == 404
                        connection.close()
                        print(f"Validated certificate, HTTPS and install enforcement: {layout}")
                finally:
                    subprocess.run(
                        [nginx, "-p", root.as_posix() + "/", "-c", conf.name, "-s", "quit"],
                        cwd=root, stdout=logs, stderr=logs, check=False, timeout=10,
                    )
                    try:
                        server.wait(timeout=10)
                    except subprocess.TimeoutExpired:
                        if os.name == "nt":
                            subprocess.run(["taskkill.exe", "/PID", str(server.pid), "/T", "/F"], check=True)
                        else:
                            server.kill()
                        server.wait(timeout=10)
        finally:
            php.terminate()


if __name__ == "__main__":
    archive, openssl, nginx, cgi = (str(Path(value).resolve()) for value in sys.argv[1:])
    with tempfile.TemporaryDirectory(prefix="point-https-") as temporary:
        root = Path(temporary).resolve()
        (root / "openssl.cnf").write_text("[req]\ndistinguished_name=dn\n[dn]\n")
        try:
            verify_archive(root, archive, openssl, nginx, cgi)
        except Exception:
            for name in ("cgi.log", "nginx.log"):
                if (root / name).is_file():
                    print((root / name).read_text(errors="replace"), file=sys.stderr)
            raise
