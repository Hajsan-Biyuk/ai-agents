#!/usr/bin/env python3
"""SSH/SFTP: src = бой (Reg.ru, только чтение), dst = тест (Beget). Доступы — ../.env.

rs.py src|dst run 'команда'   — stdin скрипта уходит в команду
rs.py src|dst put локальный удалённый
rs.py src|dst get удалённый локальный
"""

import shutil
import sys
from pathlib import Path

import paramiko


def env():
    text = (Path(__file__).resolve().parents[1] / ".env").read_text()
    return dict(x.split("=", 1) for x in text.splitlines() if "=" in x)


def connect(side):
    e, p = env(), side.upper()
    c = paramiko.SSHClient()
    c.load_system_host_keys()
    c.set_missing_host_key_policy(paramiko.AutoAddPolicy())
    c.connect(
        e[p + "_HOST"],
        22,
        e[p + "_USER"],
        e[p + "_PASS"],
        timeout=25,
        allow_agent=False,
        look_for_keys=False,
    )
    c.get_transport().set_keepalive(20)
    return c


def main():
    side, cmd = sys.argv[1:3]
    if side not in ("src", "dst"):
        sys.exit("src или dst")
    c = connect(side)
    if cmd == "run":
        stdin, out, err = c.exec_command(sys.argv[3])
        if not sys.stdin.isatty():
            shutil.copyfileobj(sys.stdin.buffer, stdin)
        stdin.channel.shutdown_write()
        shutil.copyfileobj(out, sys.stdout.buffer)
        sys.stdout.flush()
        sys.stderr.write(err.read().decode(errors="replace"))
        sys.exit(out.channel.recv_exit_status())
    s = c.open_sftp()
    if cmd == "put":
        s.put(sys.argv[3], sys.argv[4])
    elif cmd == "get":
        s.get(sys.argv[3], sys.argv[4])
    print("ok")


if __name__ == "__main__":
    main()
