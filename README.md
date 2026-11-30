# GameHub

Многопользовательская платформа пошаговых игр. Курсовая работа по дисциплине «Проектирование и разработка серверных частей интернет-ресурсов», РТУ МИРЭА.

Стек: PHP 8.3, Apache, SQLite/PDO, MVC, HTML/CSS и Vanilla JavaScript.

## Запуск

Установите Docker Desktop с Linux-контейнерами. В PowerShell проверьте порт:

```powershell
Get-NetTCPConnection -LocalPort 8086 -ErrorAction SilentlyContinue
docker compose up --build -d
```

Откройте http://localhost:8086. Файл SQLite хранится в отдельном именованном томе `gamehub_data`, приложение — в отдельном контейнере. SQLite является встроенной СУБД, отдельный сервер базы ей не нужен.
