APP_CONTAINER_NAME=image-processing-app

up-d:
	docker-compose up -d

make up:
	docker-compose up

down:
	docker-compose down

build:
	docker-compose build

worker:
	docker exec -it $(APP_CONTAINER_NAME) ./bin/console messenger:consume async -vv
