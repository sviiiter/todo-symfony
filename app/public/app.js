function todoApp() {
    return {
        todos: [],
        filter: 'all',
        loading: true,
        inflight: new Set(),
        editingId: null,
        notifications: [],
        notifId: 0,

        form: {
            title: '',
            descriptionText: '',
            description: false,
            error: '',
            loading: false,
        },

        editForm: {
            title: '',
            description: '',
        },

        get filteredTodos() {
            return this.todos.filter(todo => {
                if (this.filter === 'active') return !todo.completed;
                if (this.filter === 'done') return todo.completed;
                return true;
            });
        },

        async init() {
            try {
                this.todos = await this.api('GET', '/api/todos');
            } catch (error) {
                this.showNotification('Failed to load todos', 'error');
            } finally {
                this.loading = false;
            }
        },

        async addTodo() {
            this.form.error = '';
            const title = this.form.title.trim();

            if (!title) {
                this.form.error = 'Title is required';
                return;
            }

            this.form.loading = true;

            try {
                const body = { title };
                if (this.form.descriptionText.trim()) {
                    body.description = this.form.descriptionText.trim();
                }

                const newTodo = await this.api('POST', '/api/todos', body);
                this.todos.unshift(newTodo);
                this.form.title = '';
                this.form.descriptionText = '';
                this.form.description = false;
            } catch (error) {
                if (error.status === 422 && error.data?.errors?.title) {
                    this.form.error = error.data.errors.title;
                } else {
                    this.showNotification('Failed to add todo', 'error');
                }
            } finally {
                this.form.loading = false;
            }
        },

        async toggleComplete(todo) {
            const oldCompleted = todo.completed;
            todo.completed = !todo.completed;
            this.inflight.add(todo.id);

            try {
                await this.api('PUT', `/api/todos/${todo.id}`, { completed: todo.completed });
            } catch (error) {
                todo.completed = oldCompleted;
                this.showNotification('Failed to update todo', 'error');
            } finally {
                this.inflight.delete(todo.id);
            }
        },

        startEdit(todo) {
            this.editingId = todo.id;
            this.editForm.title = todo.title;
            this.editForm.description = todo.description || '';
        },

        cancelEdit() {
            this.editingId = null;
            this.editForm.title = '';
            this.editForm.description = '';
        },

        async saveEdit(todo) {
            const title = this.editForm.title.trim();
            if (!title) {
                return;
            }

            this.inflight.add(todo.id);

            const oldTitle = todo.title;
            const oldDescription = todo.description;
            todo.title = title;
            todo.description = this.editForm.description.trim() || null;

            try {
                await this.api('PUT', `/api/todos/${todo.id}`, {
                    title,
                    description: this.editForm.description.trim() || null,
                });
                this.editingId = null;
            } catch (error) {
                todo.title = oldTitle;
                todo.description = oldDescription;
                this.showNotification('Failed to update todo', 'error');
            } finally {
                this.inflight.delete(todo.id);
            }
        },

        async deleteTodo(id) {
            const index = this.todos.findIndex(t => t.id === id);
            if (index === -1) return;

            const oldTodo = this.todos[index];
            this.todos.splice(index, 1);
            this.inflight.add(id);

            try {
                await this.api('DELETE', `/api/todos/${id}`);
            } catch (error) {
                if (error.status !== 404) {
                    this.todos.splice(index, 0, oldTodo);
                    this.showNotification('Failed to delete todo', 'error');
                }
            } finally {
                this.inflight.delete(id);
            }
        },

        async api(method, path, body = null) {
            const options = {
                method,
                headers: {
                    'Content-Type': 'application/json',
                },
            };

            if (body) {
                options.body = JSON.stringify(body);
            }

            const response = await fetch(path, options);
            const data = response.status !== 204 ? await response.json() : null;

            if (!response.ok) {
                const error = new Error(data?.error || 'API error');
                error.status = response.status;
                error.data = data;
                throw error;
            }

            return data;
        },

        showNotification(message, type = 'error') {
            const id = this.notifId++;
            const notification = { id, message, type, show: true };
            this.notifications.push(notification);

            setTimeout(() => {
                notification.show = false;
            }, 4000);
        },
    };
}
