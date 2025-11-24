<template>
  <v-card flat>
    <v-card-title class="d-flex justify-space-between align-center">
      <span class="text-h6">Books</span>
      <div class="d-flex align-center ga-2">
        <v-btn size="small" color="primary" variant="flat" :disabled="loading" @click="addBook">
          <v-icon icon="mdi-plus" class="me-1" /> Add Book
        </v-btn>
        <v-btn size="small" variant="tonal" :loading="loading" @click="loadBooks">
          Refresh
        </v-btn>
      </div>
    </v-card-title>

    <v-data-table
      class="elevation-1"
      :headers="headers"
      :items-per-page-options="[25, 50, 100]"
      :items-per-page="25"
      :items="books"
      :loading="loading"
    >
      <template #item.author="{item}">
        {{ item.author.first_name }} {{ item.author.last_name }}
      </template>

      <template #item.published_at="{item}">
        {{ moment(item.published_at).format('MMMM YYYY') }}
      </template>

      <template #item.actions="{ item }">
        <div class="d-flex flex-nowrap">
          <v-btn
            size="small"
            variant="text"
            icon="mdi-pencil"
            :disabled="loading"
            @click="editBook(item.id)"
          />
          <v-btn
            size="small"
            variant="text"
            color="error"
            icon="mdi-delete"
            :disabled="loading"
            @click="deleteBook(item.id)"
          />
        </div>
      </template>

      <template #loading>
        <v-sheet class="pa-4 text-center">Loading books...</v-sheet>
      </template>
    </v-data-table>

    <!-- Add / Edit Dialog -->
    <v-dialog persistent v-model="dialog.open" max-width="720">
      <v-card>
        <v-card-title class="text-h6">{{ dialog.form.id ? 'Edit Book' : 'Add Book' }}</v-card-title>

        <v-card-text>
          <v-form ref="bookForm" @submit.prevent="submitDialog">
            <v-row dense>
              <v-col cols="12" sm="8">
                <v-text-field
                  label="Title"
                  v-model.trim="dialog.form.title"
                  autocomplete="off"
                />
              </v-col>
              <v-col cols="12" sm="4">
                <v-select
                  label="Author"
                  :items="authors"
                  item-title="full_name"
                  item-value="id"
                  v-model="dialog.form.author_id"
                  autocomplete="off"
                />
              </v-col>
              <v-col cols="12" sm="6">
                <v-text-field
                  label="Genre"
                  v-model.trim="dialog.form.genre"
                  autocomplete="off"
                />
              </v-col>
              <v-col cols="12" sm="6">
                <v-text-field
                  label="ISBN"
                  v-model.trim="dialog.form.isbn"
                  autocomplete="off"
                />
              </v-col>
              <v-col cols="12" sm="6">
                <v-text-field
                  label="Publish Date"
                  type="date"
                  v-model="dialog.form.published_at"
                />
              </v-col>
            </v-row>

            <button type="submit" class="d-none" />
          </v-form>
        </v-card-text>

        <v-card-actions class="justify-end">
          <v-btn variant="text" @click="closeDialog" :disabled="dialog.saving">Cancel</v-btn>
          <v-btn color="primary" :loading="dialog.saving" @click="submitDialog">
            Save
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </v-card>
</template>

<script>
import { toast } from 'vue3-toastify';
import axios from 'axios';
import moment from 'moment';

export default {
  name: 'BooksTab',

  data () {
    return {
      moment,

      loading: false,
      books: [],
      authors: [],
      headers: [
        { title: 'ID', key: 'id' },
        { title: 'Title', key: 'title' },
        { title: 'Author', key: 'author', sortable: false },
        { title: 'Genre', key: 'genre' },
        { title: 'ISBN', key: 'isbn' },
        { title: 'Publish Date', key: 'published_at' },
        { title: '', key: 'actions', sortable: false, align: 'end' },
      ],

      dialog: {
        open: false,
        saving: false,
        form: {
          id           : '',
          title        : '',
          author_id    : '',
          genre        : '',
          isbn         : '',
          published_at : '',
        },
      },
    };
  },

  methods: {
    loadBooks () {
      this.loading = true;

      return axios.get('/api/v1/books')
        .then(r => this.books = r.data)
        .catch(e => {
          toast(e.response?.data?.message || e.response?.statusText || 'Error', {type: 'error'});
          console.error(e);
        })
        .finally(() => this.loading = false);
    },

    loadAuthors () {
      return axios.get('/api/v1/authors')
        .then(r => this.authors = r.data.map(a => ({ ...a, full_name: `${a.first_name} ${a.last_name}` })))
        .catch(e => {
          toast(e.response?.data?.message || e.response?.statusText || 'Error', {type: 'error'});
          console.error(e);
        });
    },

    dialogInit () {
      this.dialog.form = {
        id           : '',
        title        : '',
        author_id    : '',
        genre        : '',
        isbn         : '',
        published_at : '',
      };
    },

    addBook () {
      this.dialogInit();
      this.dialog.open = true;
    },

    editBook (id) {
      return axios.get(`/api/v1/books/${id}`)
        .then(r => {
          const data = r.data;
          this.dialog.form = {
            id           : data.id,
            title        : data.title || '',
            author_id    : data.author_id || '',
            genre        : data.genre || '',
            isbn         : data.isbn || '',
            published_at : data.published_at ? data.published_at.substring(0, 10) : '',
          };
          this.dialog.open = true;
        })
        .catch(e => {
          toast(e.response?.data?.message || e.response?.statusText || 'Error', { type: 'error' });
          console.error(e);
        });
    },

    submitDialog () {
      if (this.dialog.saving) return;
      this.dialog.saving = true;

      const payload = {
        title        : this.dialog.form.title.trim(),
        author_id    : this.dialog.form.author_id || null,
        genre        : this.dialog.form.genre.trim() || '',
        isbn         : this.dialog.form.isbn.trim() || '',
        published_at : this.dialog.form.published_at || null,
      };

      const editing = !!this.dialog.form.id;
      const url = editing ? `/api/v1/books/${this.dialog.form.id}` : '/api/v1/books';

      axios[editing ? 'put' : 'post'](url, payload)
        .then(() => {
          toast(editing ? 'Book updated' : 'Book created', { type: 'success' });
          this.loadBooks();
          this.closeDialog();
        })
        .catch(e => {
          toast(e.response?.data?.message || e.response?.statusText || 'Error', { type: 'error' });
          console.error(e);
        })
        .finally(() => this.dialog.saving = false);
    },

    closeDialog () {
      this.dialog.open = false;
      this.dialogInit();
    },

    deleteBook (id) {
      if (!confirm('Are you sure you want to delete this book?')) return;
      this.loading = true;

      axios.delete(`/api/v1/books/${id}`)
        .then(() => {
          toast('Book deleted', { type: 'success' });
          this.loadBooks();
        })
        .catch(e => {
          toast(e.response?.data?.message || e.response?.statusText || 'Error', { type: 'error' });
          console.error(e);
        })
        .finally(() => this.loading = false);
    },
  },

  mounted () {
    this.loadAuthors().finally(() => this.loadBooks());
  },
};
</script>
