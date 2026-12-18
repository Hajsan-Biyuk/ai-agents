#!/usr/bin/env python3
"""SSH/SFTP к новому хостингу stroyk5a (Beget). Доступы — bitrix_bridge_cursor_compiled/.env.stroyk5a.

sk5.py run 'команда'            — выполнить по SSH (stdin скрипта уходит в команду)
sk5.py put локальный удалённый  — залить файл
sk5.py get удалённый локальный  — скачать файл
SK5_AS=main — войти основным аккаунтом вместо FTP-аккаунта.
"""

import os
import shlex
import sys
from pathlib import Path

import paramiko

ENV = (
    Path(__file__).resolve().parents[2] / "bitrix_bridge_cursor_compiled/.env.stroyk5a"
)


def env():
    d = {}
    for line in ENV.read_text().splitlines():
        if "=" in line and not line.startswith("#"):
            k, v = line.split("=", 1)
            d[k] = shlex.split(v)[0] if v else ""
    return d


def connect():
    e = env()
    main = os.environ.get("SK5_AS") == "main"
    user = e["SK5_BEGET_LOGIN"] if main else e["SK5_SFTP_USER"]
    pw = e["SK5_BEGET_PASS"] if main else e["SK5_SFTP_PASS"]
    c = paramiko.SSHClient()
    c.set_missing_host_key_policy(paramiko.AutoAddPolicy())
    c.connect(
        e["SK5_SFTP_HOST"],
        22,
        user,
        pw,
        timeout=20,
        allow_agent=False,
        look_for_keys=False,
    )
    return c


def main():
    cmd = sys.argv[1]
    c = connect()
    if cmd == "run":
        stdin, out, err = c.exec_command(sys.argv[2], get_pty=False)
        if not sys.stdin.isatty():
            stdin.write(sys.stdin.buffer.read())
        stdin.channel.shutdown_write()
        for line in iter(out.readline, ""):
            sys.stdout.write(line)
            sys.stdout.flush()
        sys.stderr.write(err.read().decode(errors="replace"))
        sys.exit(out.channel.recv_exit_status())
    s = c.open_sftp()
    if cmd == "put":
        s.put(sys.argv[2], sys.argv[3])
    elif cmd == "get":
        s.get(sys.argv[2], sys.argv[3])
    print("ok")


if __name__ == "__main__":
    main()
