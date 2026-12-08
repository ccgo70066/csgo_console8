#!/bin/bash
# =====================================================================
# 共用 PHP 文件同步脚本（方案一：rsync 单向同步，api -> console）
#
# 用法:
#   ./sync_shared.sh report     # 生成差异报告 + 逐文件 diff（不改动任何文件）
#   ./sync_shared.sh dry-run    # 预览同步将覆盖哪些文件（不改动任何文件）
#   ./sync_shared.sh sync       # 执行同步（api 版本覆盖 console 同名文件）
#
# 同步语义（重要）:
#   - SHARED_PATHS 条目可以是目录，也可以是单文件（如 app/functions.php），
#     单文件条目只比对/同步两边路径完全相同的那一个文件；
#   - 只更新「两边同名」的文件，源(api)独有新文件不会复制到 console，
#     避免把 api 特有代码（如 app/common/service/api）塞进后台；
#   - console 独有的文件（如 app/common/model/statistics）永远不被触碰；
#   - 需要放开「新增文件」时，把对应路径加入 ALLOW_NEW_FILES 数组。
#
# 工作流: report 查看存量漂移 -> 手动合并差异 -> dry-run 预览 -> sync
# =====================================================================

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
# 脚本可放在 csgo_api/ 内，也可放在同时包含 csgo_api、csgo_console 的父目录
if [[ -d "$SCRIPT_DIR/csgo_console" ]]; then
  BASE_DIR="$SCRIPT_DIR"
else
  BASE_DIR="$(dirname "$SCRIPT_DIR")"
fi
SRC_DIR="$BASE_DIR/csgo_console"          # 源：以 api 为准
DST_DIR="$BASE_DIR/csgo_api"      # 目标：后台
REPORT_DIR="$BASE_DIR/sync_reports"   # 报告输出目录

# ---- 同步白名单（两边共用、需保持一致的目录或单文件） ----
# 目录条目按 rsync 递归比对；文件条目（如 app/functions.php）只比对同名单文件
SHARED_PATHS=(
#  "extend/fast"
#  "extend/util"
#  "app/common/ConstDefined"
#  "app/common/library"
  "app/common"
  "resource"
  "app/functions.php"
  "app/business.php"
)

# ---- 允许源端新增文件落入目标的目录（默认空 = 只更新同名文件） ----
# 例: "extend/fast" 放开后，api 新增的类会自动出现在 console
ALLOW_NEW_FILES=(
  "resource"
)

RSYNC_EXCLUDES=(--exclude '.DS_Store' --exclude '*.swp')

ts() { date '+%Y-%m-%d %H:%M:%S'; }

# 判断某路径是否允许新增文件
allows_new() {
  local p="$1" a
  for a in "${ALLOW_NEW_FILES[@]}"; do
    [[ "$p" == "$a" || "$p" == "$a"/* ]] && return 0
  done
  return 1
}

# rsync 公共参数：默认 --existing（只更新目标已存在的文件）
# 结果写入全局数组 RSYNC_ARGS（走“字符串回读成数组”在路径含空格时会碎）
RSYNC_ARGS=()
build_rsync_args() {
  RSYNC_ARGS=(-a -c "${RSYNC_EXCLUDES[@]}")
  allows_new "$1" || RSYNC_ARGS+=(--existing)
}

# 源条目类型: dir / file / missing，供 report 与 sync 共用
src_type() {
  local p="$1"
  [[ -d "$SRC_DIR/$p" ]] && { echo dir; return; }
  [[ -f "$SRC_DIR/$p" ]] && { echo file; return; }
  echo missing
}

check_env() {
  [[ -d "$SRC_DIR/app" && -d "$DST_DIR/app" ]] || {
    echo "[$(ts)] 错误: 未找到项目目录 $SRC_DIR 或 $DST_DIR"; exit 1;
  }
}

# ---------------------- report: 差异报告 ----------------------
do_report() {
  local stamp="$(date '+%Y%m%d_%H%M%S')"
  local out="$REPORT_DIR/$stamp"
  mkdir -p "$out"
  local summary="$out/SUMMARY.txt"
  {
    echo "共用目录差异报告  $(ts)"
    echo "源: $SRC_DIR  目标: $DST_DIR"
    echo "====================================================================="
  } > "$summary"

  local p rel total_diff=0 dfile stype
  for p in "${SHARED_PATHS[@]}"; do
    stype="$(src_type "$p")"
    [[ "$stype" != missing ]] || { echo "[$p] 源不存在，跳过" >> "$summary"; continue; }
    # 单文件条目：直接比对两边同名文件，差异写入独立 .diff
    if [[ "$stype" == file ]]; then
      echo "" | tee -a "$summary"
      if [[ ! -f "$DST_DIR/$p" ]]; then
        echo "[$p] 存在差异: 目标缺失同名文件" | tee -a "$summary"
        continue
      fi
      if cmp -s "$DST_DIR/$p" "$SRC_DIR/$p"; then
        echo "[$p] 两边一致 ✓" | tee -a "$summary"
        continue
      fi
      echo "[$p] 存在差异:" | tee -a "$summary"
      total_diff=$((total_diff + 1))
      dfile="$out/$(echo "$p" | tr '/' '_').diff"
      diff -u "$DST_DIR/$p" "$SRC_DIR/$p" > "$dfile" 2>/dev/null
      echo "    diff 已输出 -> sync_reports/$stamp/$(basename "$dfile")  (${p})" >> "$summary"
      continue
    fi
    local difflist
    difflist=$(diff -rq "$DST_DIR/$p" "$SRC_DIR/$p" 2>/dev/null | grep -v '\.DS_Store')
    if [[ -z "$difflist" ]]; then
      echo ""
      echo "[$p] 两边一致 ✓" | tee -a "$summary"
      continue
    fi
    echo "" | tee -a "$summary"
    echo "[$p] 存在差异:" | tee -a "$summary"
    echo "$difflist" | tee -a "$summary" >/dev/null
    # 对内容不同的同名文件生成逐文件 diff，供手动合并
    local f same_count
    same_count=$(echo "$difflist" | grep -c ' differ$')
    total_diff=$((total_diff + same_count))
    echo "$difflist" | grep ' differ$' | while IFS= read -r line; do
      # 格式: Files <A>/path and <B>/path differ
      f="${line#Files }"
      f="${f%% and *}"
      rel="${f#"$DST_DIR"/}"
      dfile="$out/$(echo "$rel" | tr '/' '_').diff"
      diff -u "$DST_DIR/$rel" "$SRC_DIR/$rel" > "$dfile" 2>/dev/null
      echo "    diff 已输出 -> sync_reports/$stamp/$(basename "$dfile")  (${rel})" >> "$summary"
    done
  done
  echo "" | tee -a "$summary"
  echo "共 $total_diff 个同名文件内容不一致（详见各 .diff 文件），请手动合并后再执行 sync" | tee -a "$summary"
  echo "报告目录: $out"
}

# ---------------------- dry-run / sync ----------------------
# SHARED_PATHS 里的单文件条目：只同步该文件，目标缺失时沿用「只更新同名文件」语义
sync_one_file() {
  local rel="$1" mock="$2"
  local src="$SRC_DIR/$rel" dst="$DST_DIR/$rel"
  if [[ ! -f "$dst" ]]; then
    if ! allows_new "$rel"; then
      echo "[$(ts)] 跳过 ${rel}（目标无同名文件，如需新增请加入 ALLOW_NEW_FILES）"
      return 0
    fi
    if [[ $mock -eq 1 ]]; then
      echo "[$(ts)] [dry-run] $rel 将新增"
      return 0
    fi
    mkdir -p "$(dirname "$dst")"
    rsync -a -c "$src" "$dst" && echo "[$(ts)] 已新增 $rel"
    return 0
  fi
  local args=(-a -c -i) tag='已同步'
  if [[ $mock -eq 1 ]]; then
    args+=(-n)
    tag='将更新'
  fi
  # rsync -i 没输出代表内容一致（-c 按校验码判定）
  local changed
  changed=$(rsync "${args[@]}" "$src" "$dst")
  if [[ -n "$changed" ]]; then
    echo "[$(ts)] $tag $rel"
  else
    echo "[$(ts)] $rel 两边一致，无需更新"
  fi
}

do_sync() {
  local mock=0
  [[ "$1" == "dry-run" ]] && mock=1
  local p stype
  for p in "${SHARED_PATHS[@]}"; do
    stype="$(src_type "$p")"
    [[ "$stype" != missing ]] || { echo "[$(ts)] 跳过 ${p}（源不存在）"; continue; }
    [[ "$stype" != file ]] || { sync_one_file "$p" "$mock"; continue; }
    build_rsync_args "$p"
    local args=("${RSYNC_ARGS[@]}")
    if [[ $mock -eq 1 ]]; then
      args+=(-n -i)
      echo "[$(ts)] [dry-run] $p"
    else
      echo "[$(ts)] 同步 $p"
    fi
    rsync "${args[@]}" "$SRC_DIR/$p/" "$DST_DIR/$p/"
  done
  [[ $mock -eq 1 ]] && echo "[$(ts)] dry-run 结束，未改动任何文件" \
                    || echo "[$(ts)] 同步完成"
}

# ---------------------- 入口 ----------------------
check_env
case "${1:-report}" in
  report)  do_report ;;
  dry-run) do_sync dry-run ;;
  sync)
    # 同步前检查工作区是否有未提交改动，防止误覆盖无法找回
    if [[ -d "$DST_DIR/.git" ]]; then
      if [[ -n "$(git -C "$DST_DIR" status --porcelain -- "${SHARED_PATHS[@]}" 2>/dev/null)" ]]; then
        echo "[$(ts)] 警告: console 共用目录下存在未提交改动，建议先 git commit 再同步"
      fi
    fi
    do_sync sync
    ;;
  *) echo "用法: $0 {report|dry-run|sync}"; exit 1 ;;
esac
