"""Verify extracted hosting in both layouts with a simulated native HTTPS flag."""

import hashlib
import http.client
import json
import os
from pathlib import Path
import re
import secrets
import shutil
import socket
import statistics
import subprocess
import sys
import tempfile
import time
import urllib.parse
import zipfile


def verify(archive, private, fixed, measure=False):
    with zipfile.ZipFile(archive) as release:
        inventory = json.loads(release.read("DEPENDENCIES.json"))
        release.extractall(private)
    browser = "trypoint/installer" in {item["name"] for item in inventory}
    public = private / "public"
    if fixed:
        public = private.parent / "public_html"
        shutil.copytree(private / "public", public)
    key, secret = secrets.token_hex(32), secrets.token_hex(32)
    config = private / ".env"
    config.write_text(
        f"APP_ENV=production\nAPP_URL=https://test.example\nAPP_KEY={key}\nWEB_ENABLED=true\nAPI_ENABLED=true\nAUTH_ENABLED=true\n"
    )
    prior = hashlib.sha256(config.read_bytes()).digest()
    (private / "storage").mkdir()
    if browser:
        (private / "installer-authorization").write_text(f"{int(time.time()) + 600}:{secret}")
    router = public / "test-router.php"
    router.write_text(
        "<?php $_SERVER['HTTPS'] = 'on'; "
        "$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH); "
        "if ($path === '/.env') { http_response_code(404); return; } "
        "require __DIR__ . ($path === '/install.php' ? '/install.php' : '/index.php');"
    )
    with socket.socket() as listener:
        listener.bind(("127.0.0.1", 0))
        port = listener.getsockname()[1]
    environment = {
        key: value for key, value in os.environ.items()
        if not key.startswith(("APP_", "DB_", "POINT_", "AUTH_", "API_", "WEB_"))
    }
    environment.update(POINT_APP_ROOT=str(private), POINT_INSTALL_SECRET=secret)

    def call(path, form=None, authorization=None, cookie=None):
        headers = {"Host": "test.example"}
        body = None
        if form is not None:
            body = urllib.parse.urlencode(form)
            headers["Content-Type"] = "application/x-www-form-urlencoded"
        if authorization is not None:
            headers["Authorization"] = f"Bearer {authorization}"
        if cookie is not None:
            headers["Cookie"] = cookie
        connection = http.client.HTTPConnection("127.0.0.1", port, timeout=20)
        try:
            connection.request("POST" if form is not None or authorization else "GET", path, body, headers)
            response = connection.getresponse()
            return response.status, response.read().decode(), response.getheader("Set-Cookie")
        finally:
            connection.close()

    with subprocess.Popen(
        ["php", "-S", f"127.0.0.1:{port}", "-t", str(public), str(router)],
        cwd=public, env=environment, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
    ) as server:
        try:
            for _ in range(100):
                try:
                    with socket.create_connection(("127.0.0.1", port), timeout=0.1):
                        break
                except OSError:
                    time.sleep(0.05)
            endpoint = "/install.php"
            assert call(endpoint, authorization=secrets.token_hex(32))[0] == 404
            if browser:
                status, page, cookie = call(endpoint)
                assert status == 200 and "Authorize installation" in page, (status, page)
                csrf = re.search(r'name="csrf" value="([a-f0-9]+)"', page)[1]
                cookie = cookie.split(";")[0]
                assert call(endpoint, {"secret": secret}, cookie=cookie)[0] == 403
                status, page, cookie = call(endpoint, {"csrf": csrf, "secret": secret}, cookie=cookie)
                assert status == 200, (status, page)
                csrf = re.search(r'name="csrf" value="([a-f0-9]+)"', page)[1]
                cookie = cookie.split(";")[0]
                assert call(endpoint, {"csrf": csrf, "action": "review"}, cookie=cookie)[0] == 200
                status, page, _ = call(endpoint, {"csrf": csrf, "action": "install"}, cookie=cookie)
                assert status == 200, (status, page)
            else:
                status, page, _ = call(endpoint, authorization=secret)
                assert status == 200, (status, page)
            assert call(endpoint, authorization=secret)[0] == 404
            assert call("/")[0] == 200
            assert call("/api/v1/health")[0] == 200
            assert call("/api/v1/items")[0] == 401
            assert call("/login")[0] == 404
            assert call("/verify-email")[0] == 404
            assert (private / "storage/database/app.sqlite").is_file()
            assert hashlib.sha256(config.read_bytes()).digest() == prior
            if measure:
                for path in ('/', '/api/v1', '/api/v1/health'):
                    samples = []
                    for _ in range(20):
                        started = time.perf_counter()
                        assert call(path)[0] == 200
                        samples.append((time.perf_counter() - started) * 1000)
                    print(f'{path} median {statistics.median(samples):.2f} ms, p95 {sorted(samples)[18]:.2f} ms')
        finally:
            server.terminate()
            server.wait(timeout=10)
    layout = "fixed public_html" if fixed else "configurable DocumentRoot"
    print(f"{archive.name}: {layout}, {'browser' if browser else 'bearer'} setup passed")


if __name__ == "__main__":
    with tempfile.TemporaryDirectory(prefix="skeleton-hosting-") as directory:
        arguments = sys.argv[1:]
        measure = '--benchmark' in arguments
        for index, filename in enumerate(argument for argument in arguments if argument != '--benchmark'):
            for fixed in ((False,) if measure else (False, True)):
                verify(Path(filename).resolve(), Path(directory) / f"{index}-{fixed}" / "private", fixed, measure)
