# Todo Application

A modern, full-stack todo application built with Symfony 7.4 and Alpine.js. The backend provides a robust REST API for managing todos with full CRUD operations, validation, and proper error handling. The frontend delivers a clean, responsive interface with real-time updates, supporting task creation, completion toggling, inline editing, and filtering by status (All, Active, Done).

## Stack

- **Backend**: Symfony 7.4 with Doctrine ORM and PHP 8.2+
- **Frontend**: Alpine.js with Tailwind CSS for styling
- **Database**: PostgreSQL (configured in Docker Compose)
- **Development**: Docker Compose v2 for seamless local development

## Installation

### Prerequisites
- Docker and Docker Compose v2 installed on your system
- Git for cloning the repository

### Setup Steps

1. Clone the repository:
   ```bash
   git clone <repository-url>
   cd todo
   ```

2. Start the application with Docker Compose:
   ```bash
   docker compose up
   ```

3. The application will be available at:
   - Frontend: `http://localhost`
   - API: `http://localhost/api/todos`

## Usage

### Frontend
Access the web interface at `http://localhost` to:
- Create new todos with optional descriptions
- Mark todos as complete/incomplete with checkboxes
- Edit existing todos inline
- Delete todos
- Filter todos by status (All, Active, Completed)

### API Endpoints

- `GET /api/todos` - List all todos
- `POST /api/todos` - Create a new todo
- `GET /api/todos/{id}` - Get a specific todo
- `PUT /api/todos/{id}` - Update a todo
- `DELETE /api/todos/{id}` - Delete a todo

## Features

- Create, read, update, and delete todos with title, description, and completion status
- Filter todos by status (All, Active, Completed)
- Inline editing with visual feedback and error handling
- Automatic timestamps for creation and updates
- Form validation with meaningful error messages
- Clean, modern UI with smooth animations and responsive design
