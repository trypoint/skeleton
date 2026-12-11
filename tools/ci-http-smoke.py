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


def main():
    source = Path(__file__).resolve().parents[1]
    assert not (source / "public/install.php").exists(), "Web installer belongs in the hosting archive."
    with tempfile.TemporaryDirectory(prefix="point-ci-") as directory:
        root = Path(directory).resolve()
        for name in ("bin", "config", "database", "docs", "public", "routes", "src", "templates", "vendor"):
            shutil.copytree(source / name, root / name)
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
        subprocess.run(["php", "bin/console", "app:setup"], check=True, cwd=root, env=env)
        dotenv = (root / ".env").read_bytes()
        database = root / "storage/database/app.sqlite"
        with closing(sqlite3.connect(database)) as db, db:
            assert db.execute("PRAGMA user_version").fetchone()[0] >= 1
            db.execute("INSERT INTO items (owner, name) VALUES (?, ?)", ("ci", "preserved"))

        subprocess.run(["php", "bin/console", "app:setup"], check=True, cwd=root, env=env)
        subprocess.run(["php", "bin/console", "app:doctor"], check=True, cwd=root, env=env)
        assert (root / ".env").read_bytes() == dotenv
        with closing(sqlite3.connect(database)) as db, db:
            assert db.execute("SELECT name FROM items WHERE owner = ?", ("ci",)).fetchone() == ("preserved",)

        def request(path, authority=host):
            connection = http.client.HTTPConnection("127.0.0.1", port, timeout=10)
            try:
                connection.request("GET", path, headers={"Host": authority})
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
                assert status == 200 and b"Your Point application is running." in page
                status, content = request("/api/v1/health")
                assert status == 200 and json.loads(content) == {"status": "ok"}
                assert request("/api/v1/items")[0] == 401
                assert request("/install.php")[0] == 404
                status, specification = request('/api/openapi.json')
                assert status == 200 and '/api/v1/items' in json.loads(specification)['paths']
                assert request('/api/docs')[0] == 302
                assert request("/", "wrong.example")[0] == 400
            finally:
                server.terminate()
                server.wait(timeout=10)
        print("Isolated, idempotent SQLite setup and HTTP smoke passed.")


if __name__ == "__main__":
    main()
