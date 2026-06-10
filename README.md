# 🖼 Image Processing API

Асинхронный сервис обработки изображений на Symfony.

---

## 🧱 Технологический стек

### Backend

* PHP 8.x
* Symfony (Framework + Messenger)

### Инфраструктура

* Nginx
* PHP-FPM 
* Redis (очереди / брокер сообщений)

### DevOps

* Docker
* Docker Compose

---

## 🚀 Запуск проекта

```git
git clone https://github.com/phpsher/image-processing-app
```

```
cd image-processing-app
```

```bash
docker-compose up -d --build
```

```bash
docker exec -it image-processing-app composer install
```

---

## ⚙️ Очереди (Messenger)

Асинхронная обработка реализована через Symfony Messenger.

### Транспорт

* Redis

### Запуск воркера:

```bash
docker exec -it image-processing-app php bin/console messenger:consume async -vv
```

> Без запущенного воркера задачи обрабатываться не будут.

---

## 📡 API

### POST /upload

Загрузка изображения и постановка задачи в очередь.

#### Request (multipart/form-data):

| Поле       | Тип    | Описание            |
| ---------- | ------ | ------------------- |
| image      | file   | изображение         |
| type       | string | тип обработки       |
| parameters | JSON   | параметры обработки |

#### Пример:

```bash
curl -X POST http://localhost:8000/upload \
  -F "image=@image.jpg" \
  -F "type=resize" \
  -F 'parameters={"width":300,"height":200}'
```

#### Response:

```json
{
  "taskId": "uuid",
  "status": "pending"
}
```

---

### GET /download/{taskId}

Получение обработанного изображения.

#### Response:

* `200` — файл
* `404` — задача не найдена / не готова

---

