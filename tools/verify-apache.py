"""Smoke-test the extracted Skeleton with local Apache TLS and PHP FastCGI on Windows or Ubuntu."""

import os
from pathlib import Path
import secrets
import socket
import ssl
import subprocess
import sys
import tempfile
import time
import urllib.request
import zipfile


def port():
    with socket.socket() as listener:
        listener.bind(("127.0.0.1", 0))
        return listener.getsockname()[1]


def verify(root, archive, apache, openssl, php, cgi):
    private = root / "application"
    with zipfile.ZipFile(archive) as release:
        release.extractall(private)
    public = private / "public"
    host_port, worker = port(), port()
    domain = f"localhost:{host_port}"
    (private / ".env").write_text(
        f"APP_ENV=production\nAPP_URL=https://{domain}\nAPP_KEY={secrets.token_hex(32)}\n"
        "AUTH_ENABLED=true\nWEB_ENABLED=true\nAPI_ENABLED=true\n"
    )
    subprocess.run([php, "bin/console", "app:setup"], check=True, cwd=private)
    cert, key = root / "cert.pem", root / "key.pem"
    req = root / "openssl.cnf"
    req.write_text("[req]\ndistinguished_name=dn\n[dn]\n")
    subprocess.run([
        openssl, "req", "-x509", "-newkey", "rsa:2048", "-nodes", "-days", "1",
        "-config", str(req), "-subj", "/CN=localhost", "-addext", "subjectAltName=DNS:localhost",
        "-keyout", str(key), "-out", str(cert),
    ], check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    apache_root = Path(apache).resolve().parent.parent.as_posix()
    modules = ("authz_core", "dir", "mime", "rewrite", "ssl", "proxy", "proxy_fcgi", "setenvif")
    loads = "\n".join(f'LoadModule {name}_module modules/mod_{name}.so' for name in modules)
    if os.name != "nt":
        apache_root = root.as_posix()
        modules = ("mpm_event", "socache_shmcb", *modules)
        loads = '\n'.join(f'LoadModule {name}_module /usr/lib/apache2/modules/mod_{name}.so'
                          for name in modules)
        loads += '\nTypesConfig /etc/mime.types'
    config = root / "httpd.conf"
    config.write_text(f"""
    ServerRoot "{apache_root}"
    ServerName {domain}
    Listen 127.0.0.1:{host_port} https
    PidFile "{(root / 'apache.pid').as_posix()}"
    ErrorLog "{(root / 'apache-error.log').as_posix()}"
    {loads}
    TraceEnable Off
    SSLEngine on
    SSLCertificateFile "{cert.as_posix()}"
    SSLCertificateKeyFile "{key.as_posix()}"
    ProxyFCGIBackendType GENERIC
    ProxyFCGISetEnvIf "true" SCRIPT_FILENAME "{(public / 'index.php').as_posix()}"
    DocumentRoot "{public.as_posix()}"
    <Directory "{public.as_posix()}">
        AllowOverride All
        Require all granted
    </Directory>
    <Files "index.php">
        SetHandler "proxy:fcgi://127.0.0.1:{worker}/"
    </Files>
    """)
    env = dict(os.environ, PHP_FCGI_CHILDREN="0", POINT_APP_ROOT=str(private))
    with (root / "console.log").open("w") as log, subprocess.Popen(
        [cgi, "-b", f"127.0.0.1:{worker}"], stdout=log, stderr=log, env=env,
    ) as backend, subprocess.Popen(
        [apache, "-X", "-f", config.as_posix()], stdout=log, stderr=log, cwd=root,
    ) as server:
        try:
            for _ in range(150):
                if backend.poll() is not None:
                    raise RuntimeError("PHP FastCGI exited during startup.")
                try:
                    with socket.create_connection(("127.0.0.1", worker), timeout=0.2):
                        break
                except OSError:
                    time.sleep(0.1)
            else:
                raise RuntimeError("PHP FastCGI did not start.")
            context = ssl.create_default_context(cafile=str(cert))
            for _ in range(100):
                if server.poll() is not None:
                    raise RuntimeError("Apache exited during startup.")
                try:
                    with urllib.request.urlopen(f"https://{domain}/api/v1/health", context=context, timeout=15) as response:
                        assert response.status == 200 and b'"ok"' in response.read()
                        break
                except TimeoutError:
                    continue
                except urllib.error.URLError as error:
                    if isinstance(error, urllib.error.HTTPError):
                        raise RuntimeError(error.read().decode()) from error
                    time.sleep(0.1)
            else:
                raise RuntimeError("Apache did not respond.")
            for path, expected in (("/", 200), ("/.env", 403), ("/login", 404)):
                try:
                    with urllib.request.urlopen(f"https://{domain}{path}", context=context, timeout=10) as response:
                        status = response.status
                except urllib.error.HTTPError as error:
                    status = error.code
                assert status == expected, (path, status, expected)
            trace = urllib.request.Request(f"https://{domain}/", method="TRACE")
            try:
                urllib.request.urlopen(trace, context=context, timeout=10).close()
                raise AssertionError('TRACE was accepted.')
            except urllib.error.HTTPError as error:
                assert error.code == 405, error.code
            print("Local Apache TLS, rewrite routing, public root and production authentication gate passed.")
        finally:
            server.terminate()
            backend.terminate()
            server.wait(timeout=10)
            backend.wait(timeout=10)


if __name__ == "__main__":
    with tempfile.TemporaryDirectory(prefix="skeleton-apache-") as directory:
        root = Path(directory).resolve()
        try:
            verify(root, *(str(Path(value).resolve()) for value in sys.argv[1:]))
        except Exception:
            for name in ("console.log", "apache-error.log"):
                if (root / name).is_file():
                    print((root / name).read_text(errors="replace"), file=sys.stderr)
            raise
