-- Se corre DESPUES de copiar los datos de MySQL.
--
-- En MySQL el AUTO_INCREMENT viaja con la tabla; en PostgreSQL los IDs los da una
-- secuencia aparte que la copia de datos NO actualiza. Sin este paso, el primer
-- INSERT de la aplicacion intenta usar el id 1 y falla por clave duplicada.
do $$
declare
    fila record;
begin
    for fila in
        select c.table_name,
               c.column_name,
               pg_get_serial_sequence(quote_ident(c.table_schema) || '.' || quote_ident(c.table_name), c.column_name) as secuencia
        from information_schema.columns c
        where c.table_schema = current_schema()
    loop
        if fila.secuencia is not null then
            execute format(
                'select setval(%L, coalesce((select max(%I) from %I.%I), 0) + 1, false)',
                fila.secuencia, fila.column_name, current_schema(), fila.table_name
            );
            raise notice 'secuencia reiniciada: % (%)', fila.secuencia, fila.table_name;
        end if;
    end loop;
end $$;
