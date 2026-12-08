#!/bin/sh
# 启动靶机调度台（点一下部署、状态展示、超时回收）
set -e
cd "$(dirname "$0")/.."
exec python3 scheduler/server.py
