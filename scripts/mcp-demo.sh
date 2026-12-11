#!/usr/bin/env bash
# MCP smoke test: initialize, tools/list and both tools over HTTP. Fails if a tool errors.
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"
source "$ROOT/scripts/flow-lib.sh"
echo "> initialize"
mcp_call '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-06-18","capabilities":{},"clientInfo":{"name":"mcp-demo.sh","version":"1"}}}' | jq -c .
echo "> notifications/initialized (HTTP $(curl -s -o /dev/null -w '%{http_code}' "$MCP_URL/mcp" -H 'Content-Type: application/json' -d '{"jsonrpc":"2.0","method":"notifications/initialized"}'))"
echo "> tools/list"
mcp_call '{"jsonrpc":"2.0","id":2,"method":"tools/list"}' | jq -c '.result.tools[] | {name, description}'
echo "> tools/call search_bookings {\"guest\":\"partner\"}"
s="$(mcp_call '{"jsonrpc":"2.0","id":3,"method":"tools/call","params":{"name":"search_bookings","arguments":{"guest":"partner"}}}')"
echo "$s" | jq -c '{isError: .result.isError, count: (.result.structuredContent.items | length), first: .result.structuredContent.items[0]}'
echo "> tools/call revenue_today {}"
r="$(mcp_call '{"jsonrpc":"2.0","id":4,"method":"tools/call","params":{"name":"revenue_today","arguments":{}}}')"
echo "$r" | jq -c '.result'
[ "$(echo "$s" | jq .result.isError)" = false ] && [ "$(echo "$r" | jq .result.isError)" = false ] || { echo "MCP tool failed" >&2; exit 1; }
echo "mcp ok"
