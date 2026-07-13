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
make build
make up-d
```

---

## ⚙️ Очереди (Messenger)

Асинхронная обработка реализована через Symfony Messenger.

### Транспорт

* Redis

### Запуск воркера:

```bash
make worker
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
  -F "type=set_watermark" \
  -F 'parameters={"watermark_text": "some text"}'
```

#### Response:

```json
{
    "message": "Upload successfully",
    "data": {
        "taskId": "e7f8c9d0-1a2b-3c4d-5e6f-7g8h9i0j1k2l"
    }
}
```

---

### GET /download/{taskId}

Получение обработанного изображения.

#### Response:

* `200` — файл
* `404` — задача не найдена / не готова

---

