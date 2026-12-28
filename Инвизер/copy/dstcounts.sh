$M -N -e "show tables like 'wp\_%'" | while read -r t; do echo "$t $($M -N -e "select count(*) from \`$t\`" </dev/null)"; done
