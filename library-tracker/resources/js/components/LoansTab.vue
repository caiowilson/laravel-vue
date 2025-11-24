<template>
  <v-card flat>
    <v-card-title class="d-flex justify-space-between align-center">
      <span class="text-h6">Loans</span>
      <div class="d-flex align-center ga-2">
        <v-btn size="small" color="primary" variant="flat" :disabled="loading" @click="addLoan">
          <v-icon icon="mdi-plus" class="me-1" /> Add Loan
        </v-btn>
        <v-btn size="small" variant="tonal" :loading="loading" @click="loadLoans">
          Refresh
        </v-btn>
      </div>
    </v-card-title>

    <v-data-table
      class="elevation-1"
      :headers="headers"
      :items-per-page-options="[25, 50, 100]"
      :items-per-page="25"
      :items="loans"
      :loading="loading"
    >
      <template #item.loaned_at="{item}">
        {{ moment(item.loaned_at).format('MMM Do YYYY \\a\\t h:mm A') }}
      </template>

      <template #item.returned_at="{item}">
        {{ item.returned_at ? moment(item.returned_at).format('MMM Do YYYY \\a\\t h:mm A') : '-' }}
      </template>

      <template #item.user="{item}">
        {{ item.user?.name || '—' }}
      </template>

      <template #item.book="{item}">
        {{ item.book?.title || '—' }}
      </template>

      <template #item.actions="{ item }">
        <div class="d-flex flex-nowrap">
          <v-btn
            size="small"
            variant="text"
            icon="mdi-pencil"
            :disabled="loading"
            @click="editLoan(item.id)"
          />
          <v-btn
            size="small"
            variant="text"
            color="error"
            icon="mdi-delete"
            :disabled="loading"
            @click="deleteLoan(item.id)"
          />
        </div>
      </template>

      <template #loading>
        <v-sheet class="pa-4 text-center">Loading loans...</v-sheet>
      </template>
    </v-data-table>

    <!-- Add / Edit Dialog -->
    <v-dialog persistent v-model="dialog.open" max-width="720">
      <v-card>
        <v-card-title class="text-h6">{{ dialog.form.id ? 'Edit Loan' : 'Add Loan' }}</v-card-title>

        <v-card-text>
          <v-form ref="loanForm" @submit.prevent="submitDialog">
            <v-row dense>
              <v-col cols="12" sm="6">
                <v-select
                  label="User"
                  :items="users"
                  item-title="name"
                  item-value="id"
                  v-model="dialog.form.user_id"
                  :disabled="!!dialog.form.id"
                />
              </v-col>
              <v-col cols="12" sm="6">
                <v-select
                  label="Book"
                  :items="books"
                  item-title="title"
                  item-value="id"
                  v-model="dialog.form.book_id"
                  :disabled="!!dialog.form.id"
                />
              </v-col>
              <v-col cols="12" sm="6">
                <v-text-field
                  label="Return Date"
                  type="datetime-local"
                  v-model="dialog.form.returned_at"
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
  name: 'LoansTab',

  data () {
    return {
      moment,

      loading: false,
      loans: [],
      books: [],
      users: [],
      headers: [
        { title: 'ID', key: 'id' },
        { title: 'User', key: 'user.name' },
        { title: 'Book', key: 'book.title' },
        { title: 'Loan Date', key: 'loaned_at' },
        { title: 'Return Date', key: 'returned_at' },
        { title: '', key: 'actions', sortable: false, align: 'end' },
      ],

      dialog: {
        open: false,
        saving: false,
        form: {
          id         : '',
          user_id    : '',
          book_id    : '',
          returned_at: '',
        },
      },
    };
  },

  methods: {
    loadLoans () {
      this.loading = true;

      return axios.get('/api/v1/loans')
        .then(r => this.loans = r.data)
        .catch(e => {
          toast(e.response?.data?.message || e.response?.statusText || 'Error', {type: 'error'});
          console.error(e);
        })
        .finally(() => this.loading = false);
    },

    loadUsers () {
      return axios.get('/api/v1/users')
        .then(r => this.users = r.data)
        .catch(e => {
          toast(e.response?.data?.message || e.response?.statusText || 'Error', {type: 'error'});
          console.error(e);
        });
    },

    loadBooks () {
      return axios.get('/api/v1/books')
        .then(r => this.books = r.data)
        .catch(e => {
          toast(e.response?.data?.message || e.response?.statusText || 'Error', {type: 'error'});
          console.error(e);
        });
    },

    dialogInit () {
      this.dialog.form = {
        id         : '',
        user_id    : '',
        book_id    : '',
        returned_at: '',
      };
    },

    addLoan () {
      this.dialogInit();
      this.dialog.open = true;
    },

    editLoan (id) {
      return axios.get(`/api/v1/loans/${id}`)
        .then(r => {
          const data = r.data;
          this.dialog.form = {
            id         : data.id,
            user_id    : data.user_id,
            book_id    : data.book_id,
            returned_at: data.returned_at ? data.returned_at.slice(0, 16) : '',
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

      const editing = !!this.dialog.form.id;
      const payload = editing ? {
        returned_at: this.dialog.form.returned_at
          ? moment(this.dialog.form.returned_at).toISOString()
          : null,
      } : {
        user_id    : this.dialog.form.user_id,
        book_id    : this.dialog.form.book_id,
        returned_at: this.dialog.form.returned_at
          ? moment(this.dialog.form.returned_at).toISOString()
          : null,
      };

      const url = editing ? `/api/v1/loans/${this.dialog.form.id}` : '/api/v1/loans';

      axios[editing ? 'put' : 'post'](url, payload)
        .then(() => {
          toast(editing ? 'Loan updated' : 'Loan created', { type: 'success' });
          this.loadLoans();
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

    deleteLoan (id) {
      if (!confirm('Are you sure you want to delete this loan?')) return;
      this.loading = true;

      axios.delete(`/api/v1/loans/${id}`)
        .then(() => {
          toast('Loan deleted', { type: 'success' });
          this.loadLoans();
        })
        .catch(e => {
          toast(e.response?.data?.message || e.response?.statusText || 'Error', { type: 'error' });
          console.error(e);
        })
        .finally(() => this.loading = false);
    },
  },

  mounted () {
    Promise.all([this.loadUsers(), this.loadBooks()]).finally(() => this.loadLoans());
  },
};
</script>
