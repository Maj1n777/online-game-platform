# Маршруты и контроллеры

Источник: `app/routes.php`. Все POST требуют CSRF (`_csrf` в форме или `X-CSRF-Token` для JSON). Роль, поле и победителя клиент не определяет.

| Метод | Путь | Контроллер → метод | Доступ / назначение |
| --- | --- | --- | --- |
| GET | `/` | PageController → home | Все, главная |
| GET | `/catalog` | PageController → catalog | Все, каталог/правила |
| GET | `/health` | PageController → health | Все, доступность БД |
| GET | `/register` | AuthController → registerForm | Все, форма |
| POST | `/register` | AuthController → register | Все, регистрация и вход |
| GET | `/login` | AuthController → loginForm | Все, форма |
| POST | `/login` | AuthController → login | Все, проверка пароля |
| POST | `/logout` | AuthController → logout | Авторизованный |
| POST | `/password` | AuthController → password | Авторизованный |
| GET | `/dashboard` | ProfileController → dashboard | Авторизованный, профиль/статистика |
| GET | `/history?page=N` | ProfileController → history | Авторизованный, 20 строк |
| GET | `/leaderboard` | ProfileController → leaderboard | Авторизованный, топ-100 |
| GET | `/rooms` | RoomController → index | Авторизованный, лобби |
| POST | `/rooms` | RoomController → create | Авторизованный, game_id |
| POST | `/rooms/{id}/join` | RoomController → join | Авторизованный, второе место |
| GET | `/rooms/{id}` | RoomController → show | Участник либо администратор-наблюдатель |
| GET | `/api/rooms/{id}` | RoomController → state | Участник либо администратор |
| POST | `/api/rooms/{id}/move` | RoomController → move | Участник, action/version |
| POST | `/api/rooms/{id}/resign` | RoomController → resign | Участник, version |
| POST | `/api/rooms/{id}/cancel` | RoomController → cancel | Хозяин ожидающей комнаты, version |
| GET | `/admin?q=строка` | AdminController → index | Администратор, показатели/поиск/игры/партии |
| POST | `/admin/users/{id}/block` | AdminController → block | Администратор, blocked 0/1 |
| POST | `/admin/games/{id}` | AdminController → game | Администратор, enabled 0/1 |

ID положительные, до 9 цифр. Неизвестное сочетание метода/пути даёт 404. Гостю защищённый маршрут даёт 401, неверной роли/чужому участнику — 403. Наблюдатель не может ходить за игроков.

## Формы

Регистрация: username/email/password/password_confirmation. Вход: username/password. Смена пароля: current_password/new_password/password_confirmation. Все формы также включают _csrf. Успех — HTTP 303 с Location. Ошибки регистрации/входа сохраняют логин/email, но не пароль.

## JSON API

Тело хода:

```json
{"action": 4, "version": 1}
```

В крестиках-ноликах action — клетка 0…8, в Connect Four — столбец 0…6. Ожидается JSON-объект и целые значения либо корректные десятичные строки. Массивы/дроби/отрицательные координаты отклоняются. Поля winner_id, board, status не используются.

Пример состояния (также возвращается после успешного действия):

```json
{
  "id": 1, "game": "tic-tac-toe", "title": "Крестики-нолики",
  "status": "active", "version": 2,
  "board": [1,0,0,0,0,0,0,0,0], "move_count": 1,
  "host": {"id": 1, "name": "PlayerOne"},
  "guest": {"id": 2, "name": "PlayerTwo"},
  "viewer_id": 1, "turn_id": 2, "result": null
}
```

В ожидании guest/turn_id могут быть NULL. После завершения turn_id = NULL, result содержит winner_id (NULL при ничьей) и reason. У неучаствующего администратора viewer_id отличается от обоих участников, и кнопки действий не показываются.

Ошибка: `{"error":"Сейчас ход соперника."}`.

| Статус | Причина |
| --- | --- |
| 200 | HTML/состояние/действие API успешно |
| 303 | Успешная HTML-форма, переход по Location |
| 401 | Требуется вход |
| 403 | CSRF, блокировка/отзыв сессии, чужая комната, роль |
| 404 | Маршрут/сущность не найдены |
| 409 | Устаревшая версия, чужая очередь, занятая/закрытая комната, повтор логина/email |
| 422 | Неверные данные, занятая клетка, полный столбец, недоступная игра |
| 429 | Лимит входа/регистрации |
| 500 | Непредвиденная ошибка, подробности только в журнале |

API использует cookie-сессию того же origin, CORS не разрешён. Следующую версию нельзя вычислять самостоятельно — используйте ответ сервера.
