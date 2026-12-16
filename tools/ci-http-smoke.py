"""Verify isolated setup, SQLite migration state and HTTP routes using a built-in PHP server."""

from contextlib import closing
import http.client
import json
import os
from pathlib import Path
import shutil
import socket
import sqlite3
import subprocess
import tempfile
import time


def main(items_example: bool):
    source = Path(__file__).resolve().parents[1]
    assert not (source / "public/install.php").exists(), "Web installer belongs in the hosting archive."
    with tempfile.TemporaryDirectory(prefix="point-ci-") as directory:
        root = Path(directory).resolve()
        for name in ("bin", "config", "database", "docs", "examples", "lang", "public", "routes", "src", "templates", "vendor"):
            shutil.copytree(source / name, root / name)
        french = root / "lang/fr"
        french.mkdir()
        (french / "locale.json").write_text(json.dumps({"name": "French", "direction": "ltr"}), encoding="utf-8")
        (french / "messages.json").write_text(json.dumps({"welcome.title": "Bienvenue"}), encoding="utf-8")
        shutil.copyfile(source / ".env.example", root / ".env.example")

        with socket.socket() as listener:
            listener.bind(("127.0.0.1", 0))
            port = listener.getsockname()[1]
        host = f"127.0.0.1:{port}"
        env = {
            key: value for key, value in os.environ.items()
            if not key.startswith(("APP_", "DB_", "POINT_", "AUTH_", "API_", "WEB_", "CORS_", "MAIL_"))
        }
        env["APP_URL"] = "http://" + host
        env["API_DOCS_ENABLED"] = "true"
        env["API_ITEMS_EXAMPLE"] = "true" if items_example else "false"
        env["AUTH_ENABLED"] = "true" if items_example else "false"
        if items_example:
            env["APP_NAME"] = "Point Application"
        subprocess.run(["php", "bin/console", "app:setup"], check=True, cwd=root, env=env)
        dotenv = (root / ".env").read_bytes()
        database = root / "storage/database/app.sqlite"
        with closing(sqlite3.connect(database)) as db, db:
            assert db.execute("PRAGMA user_version").fetchone()[0] >= 1
            tables = db.execute("SELECT COUNT(*) FROM sqlite_master WHERE name IN ('items', 'api_tokens')").fetchone()
            assert tables == (2 if items_example else 0,)
            db.execute("INSERT INTO rate_limits (bucket, window, hits) VALUES (?, ?, ?)", ("ci", 1, 2))

        subprocess.run(["php", "bin/console", "app:setup"], check=True, cwd=root, env=env)
        subprocess.run(["php", "bin/console", "app:doctor"], check=True, cwd=root, env=env)
        assert (root / ".env").read_bytes() == dotenv
        with closing(sqlite3.connect(database)) as db, db:
            assert db.execute("SELECT hits FROM rate_limits WHERE bucket = ?", ("ci",)).fetchone() == (2,)

        def request(path, authority=host, method="GET", body=None, headers=None):
            connection = http.client.HTTPConnection("127.0.0.1", port, timeout=10)
            try:
                connection.request(method, path, body=body, headers={"Host": authority, **(headers or {})})
                response = connection.getresponse()
                return response.status, response.read()
            finally:
                connection.close()

        with (root / "server.log").open("w") as log, subprocess.Popen(
            ["php", "-S", host, "-t", "public"], cwd=root, env=env, stdout=log, stderr=log,
        ) as server:
            try:
                for _ in range(120):
                    if server.poll() is not None:
                        raise RuntimeError(f"PHP server exited with {server.returncode}.")
                    try:
                        with socket.create_connection(("127.0.0.1", port), timeout=0.1):
                            break
                    except OSError:
                        time.sleep(0.1)
                else:
                    raise RuntimeError("PHP HTTP server did not start.")
                status, page = request("/")
                assert status == 200 and b"<h1>Welcome</h1>" in page and b"The application is running." in page
                status, page = request("/", headers={"Accept-Language": "en;q=0.2, ro-RO;q=0.9"})
                assert status == 200 and b'<html lang="ro" dir="ltr">' in page and b"<h1>Bun venit</h1>" in page
                status, page = request("/", headers={"Accept-Language": "fr-CA, en;q=0.5"})
                assert status == 200 and b'<html lang="fr" dir="ltr">' in page and b"<h1>Bienvenue</h1>" in page
                assert b"The application is running." in page
                status, page = request("/", headers={"Accept-Language": "ro;q=0, es"})
                assert status == 200 and b'<html lang="en" dir="ltr">' in page
                status, page = request("/?lang=fr", headers={"Accept-Language": "ro"})
                assert status == 200 and b"<h1>Bienvenue</h1>" in page
                status, content = request("/api/v1/health")
                assert status == 200 and json.loads(content) == {"status": "ok"}
                assert request("/api/v1/items")[0] == (401 if items_example else 404)
                assert request("/install.php")[0] == 404
                status, specification = request('/api/openapi.json')
                assert status == 200 and ("/api/v1/items" in json.loads(specification)["paths"]) == items_example
                assert request('/api/docs')[0] == 302
                assert request("/", "wrong.example")[0] == 400
                if items_example:
                    status, page = request("/login", headers={"Accept-Language": "ro"})
                    assert status == 200 and b"<h1>Autentificare</h1>" in page
                    status, page = request("/forgot-password", headers={"Accept-Language": "ro"})
                    assert status == 200 and b"Solicit" in page and b"Trimite codul" in page
                    status, page = request("/login?lang=ro", headers={"Accept-Language": "en"})
                    assert status == 200 and b'action="/login?lang=ro"' in page
                    assert b'href="/register?lang=ro"' in page
                    cli = ["php", "examples/items/console.php"]
                    token = subprocess.check_output(cli + ["api:token:create", "ci", "write"], cwd=root, env=env).strip()
                    headers = {"Authorization": "Bearer " + token.decode("ascii"), "Content-Type": "application/json"}
                    status, item = request("/api/v1/items", method="POST", body='{"name":"fixture"}', headers=headers)
                    assert status == 201 and json.loads(item)["name"] == "fixture"
                    subprocess.run(cli + ["api:token:revoke"], input=token + b"\n", cwd=root, env=env, check=True)
                    assert request("/api/v1/items", headers=headers)[0] == 401
            finally:
                server.terminate()
                server.wait(timeout=10)
        profile = "items example" if items_example else "standard"
        print(f"Isolated, idempotent SQLite setup and HTTP smoke passed for the {profile} profile.")


if __name__ == "__main__":
    main(False)
    main(True)
