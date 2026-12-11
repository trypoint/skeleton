"""Create a project from a local release ZIP and exercise Composer start and account mail."""

import hashlib
import http.cookiejar
import json
from pathlib import Path
import re
import secrets
import socket
import subprocess
import sys
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request


def port():
    with socket.socket() as listener:
        listener.bind(("127.0.0.1", 0))
        return listener.getsockname()[1]


def wait_http(url, expected, process):
    for _ in range(120):
        if process.poll() is not None:
            raise RuntimeError(f"Server exited with {process.returncode}")
        try:
            with urllib.request.urlopen(url, timeout=1) as response:
                if response.status == expected:
                    return
        except OSError:
            time.sleep(0.1)
    raise RuntimeError(f"Server did not answer at {url}")


def verify(archive, php, composer, mailpit):
    src = Path(archive).resolve()
    metadata = json.dumps({
        "type": "package",
        "package": {
            "name": "trypoint/skeleton",
            "version": "0.1.0-alpha.1",
            "type": "project",
            "dist": {"type": "zip", "url": src.as_posix(), "shasum": hashlib.sha1(src.read_bytes()).hexdigest()},
        },
    })
    with tempfile.TemporaryDirectory(prefix="skeleton-create-project-") as directory:
        root = Path(directory)
        app = root / "app"
        subprocess.run([
            php, composer, "create-project", "--no-interaction", "--repository=" + metadata,
            "trypoint/skeleton", str(app), "0.1.0-alpha.1",
        ], cwd=root, check=True)
        for command in (["setup"], ["setup"]):
            subprocess.run([php, composer, *command], cwd=app, check=True)
        config = app / ".env"
        original = config.read_text()
        smtp, inbox = port(), port()
        config.write_text(original.replace("AUTH_ENABLED=false", "AUTH_ENABLED=true").replace(
            "MAIL_DSN=\n", f"MAIL_DSN=smtp://127.0.0.1:{smtp}\n",
        ).replace("MAIL_FROM_ADDRESS=\n", "MAIL_FROM_ADDRESS=app@example.invalid\n"))
        present = config.read_bytes()
        with (root / "log").open("w") as log, subprocess.Popen([
            mailpit, "--listen", f"127.0.0.1:{inbox}", "--smtp", f"127.0.0.1:{smtp}",
        ], stdout=log, stderr=log) as mail:
            web = subprocess.Popen([php, composer, "start"], cwd=app, stdout=log, stderr=log)
            try:
                base = "http://localhost:8080"
                mail_url = f"http://127.0.0.1:{inbox}"
                wait_http(mail_url + "/api/v1/messages", 200, mail)
                wait_http(base + "/api/v1/health", 200, web)
                assert config.read_bytes() == present

                def browser():
                    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

                def session_id(session):
                    cookies = next(h.cookiejar for h in session.handlers if hasattr(h, 'cookiejar'))
                    return next(cookie.value for cookie in cookies if cookie.name == 'POINTSESSION')

                client = browser()
                email = "owner@example.invalid"
                password = secrets.token_hex(16)

                def visit(path, form=None, session=None):
                    requester = session or client
                    body = None if form is None else urllib.parse.urlencode(form).encode()
                    try:
                        with requester.open(base + path, data=body, timeout=10) as response:
                            return response.status, response.read().decode(), response.geturl()
                    except urllib.error.HTTPError as error:
                        return error.code, error.read().decode(), error.geturl()

                def csrf(path, session=None):
                    status, page, _ = visit(path, session=session)
                    assert status == 200, (status, page)
                    return re.search(r'name="csrf" value="([a-f0-9]+)"', page)[1]

                def mail_code(count):
                    for _ in range(30):
                        with urllib.request.urlopen(mail_url + "/api/v1/messages", timeout=5) as response:
                            messages = json.load(response)["messages"]
                        if len(messages) >= count:
                            with urllib.request.urlopen(mail_url + "/api/v1/message/" + messages[0]["ID"]) as response:
                                data = json.load(response)
                            return re.search(r'\b[0-9a-f]{64}\b', data["Text"])[0]
                        time.sleep(0.15)
                    raise RuntimeError("Account code did not reach test SMTP.")

                assert visit("/register", {"csrf": csrf("/register"), "email": email, "password": password})[2].endswith("/login")
                initial_session = session_id(client)
                assert visit("/login", {"csrf": csrf("/login"), "email": email, "password": password})[2].endswith("/dashboard")
                assert session_id(client) != initial_session
                assert visit("/verify-email", {"action": "request", "email": email})[0] == 403
                known = visit("/verify-email", {"csrf": csrf("/verify-email"),
                              "action": "request", "email": email})
                assert known[0] == 200
                unknown = visit("/verify-email", {"csrf": csrf("/verify-email"), "action": "request",
                                "email": "missing@example.invalid"})
                assert unknown[:2] == known[:2]
                code = mail_code(1)
                assert visit("/verify-email", {"csrf": csrf("/verify-email"), "action": "consume", "code": code})[2].endswith("/login")
                assert visit("/verify-email", {"csrf": csrf("/verify-email"), "action": "consume", "code": code})[0] == 422

                reset = browser()
                assert visit("/forgot-password", {"csrf": csrf("/forgot-password", reset),
                             "action": "request", "email": email}, reset)[0] == 200
                new = secrets.token_hex(16)
                assert visit("/reset-password", {"csrf": csrf("/reset-password", reset), "action": "consume",
                             "code": mail_code(2), "password": new}, reset)[2].endswith("/login")
                assert visit("/dashboard")[2].endswith("/login")
                assert visit("/login", {"csrf": csrf("/login"), "email": email, "password": password})[0] == 422
                assert visit("/login", {"csrf": csrf("/login"), "email": email, "password": new})[2].endswith("/dashboard")
                latest_session = session_id(client)
                assert visit("/logout", {"csrf": csrf("/dashboard")})[2] == base + "/"
                assert session_id(client) != latest_session
                assert visit("/dashboard")[2].endswith("/login")
                print("Local create-project, SMTP codes, replay rejection, session rotation and logout passed.")
            finally:
                if web.poll() is None:
                    subprocess.run(["taskkill.exe", "/PID", str(web.pid), "/T", "/F"], stdout=log, stderr=log)
                web.wait(timeout=10)
                mail.terminate()
                mail.wait(timeout=10)


if __name__ == "__main__":
    verify(*sys.argv[1:])
