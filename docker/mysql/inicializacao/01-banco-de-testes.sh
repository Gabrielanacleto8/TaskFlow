# Cria o banco usado pelos testes automatizados e concede acesso ao usuário da aplicação.
# Este arquivo é carregado (source) pelo entrypoint oficial do MySQL, que fornece docker_process_sql.
docker_process_sql --database=mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`${MYSQL_DATABASE}_testes\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON \`${MYSQL_DATABASE}_testes\`.* TO '${MYSQL_USER}'@'%';
FLUSH PRIVILEGES;
SQL
