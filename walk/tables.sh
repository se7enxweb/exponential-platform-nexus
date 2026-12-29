# names and number of rows of every table, one per line
case "$DB" in
    mysql) T="select table_name from information_schema.tables where table_schema='site' order by 1" ;;
    pgsql) T="select tablename from pg_tables where schemaname='public' order by 1" ;;
    sqlite) T="select name from sqlite_master where type='table' and name not like 'sqlite%' order by 1" ;;
esac
tables() { for t in $(sql "$T"); do echo "$t $(sql "select count(*) from $t")"; done; }
# every column of every table with its type, one per line
columns() { case "$DB" in
    mysql) sql "select concat(table_name,' ',column_name,' ',column_type,' ',is_nullable,' ',ifnull(column_default,'')) from information_schema.columns where table_schema='site' order by 1" ;;
    pgsql) sql "select table_name||' '||column_name||' '||data_type||' '||is_nullable||' '||coalesce(column_default,'') from information_schema.columns where table_schema='public' order by 1" ;;
    sqlite) sql "select m.name||' '||c.name||' '||c.type||' '||c.[notnull]||' '||coalesce(c.dflt_value,'') from sqlite_master m, pragma_table_info(m.name) c where m.type='table' and m.name not like 'sqlite%' order by 1" ;;
esac; }
