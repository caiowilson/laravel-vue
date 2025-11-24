<template>
  <v-card flat>
    <v-card-title class="d-flex justify-space-between align-center">
      <span class="text-h6">Users</span>
      <div class="d-flex align-center ga-2">
        <v-btn size="small" color="primary" variant="flat" :disabled="loading" @click="addUser">
          <v-icon icon="mdi-plus" class="me-1" /> Add User
        </v-btn>
        <v-btn size="small" variant="tonal" :loading="loading" @click="loadUsers">
          Refresh
        </v-btn>
      </div>
    </v-card-title>

    <v-data-table
      class="elevation-1"
      :headers="headers"
      :items-per-page-options="[25, 50, 100]"
      :items-per-page="25"
      :items="users"
      :loading="loading"
    >
      <template #item.created_at="{item}">
        {{ moment(item.created_at).format('MMM Do YYYY') }}
      </template>

      <template #item.actions="{ item }">
        <div class="d-flex flex-nowrap">
          <v-btn
            size="small"
            variant="text"
            icon="mdi-pencil"
            :disabled="loading"
            @click="editUser(item.id)"
          />
          <v-btn
            size="small"
            variant="text"
            color="error"
            icon="mdi-delete"
            :disabled="loading"
            @click="deleteUser(item.id)"
          />
        </div>
      </template>

      <template #loading>
        <v-sheet class="pa-4 text-center">Loading users...</v-sheet>
      </template>
    </v-data-table>

    <!-- Add / Edit Dialog -->
    <v-dialog persistent v-model="dialog.open" max-width="640">
      <v-card>
        <v-card-title class="text-h6">{{ dialog.form.id ? 'Edit User' : 'Add User' }}</v-card-title>

        <v-card-text>
          <v-form ref="userForm" @submit.prevent="submitDialog">
            <v-row dense>
              <v-col cols="12" sm="6">
                <v-text-field
                  label="Name"
                  v-model.trim="dialog.form.name"
                  autocomplete="off"
                />
              </v-col>
              <v-col cols="12" sm="6">
                <v-text-field
                  label="Email"
                  v-model.trim="dialog.form.email"
                  autocomplete="off"
                  type="email"
                />
              </v-col>
              <v-col cols="12" sm="6">
                <v-text-field
                  label="Password"
                  v-model="dialog.form.password"
                  autocomplete="new-password"
                  type="password"
                  :hint="dialog.form.id ? 'Leave blank to keep existing password' : ''"
                  persistent-hint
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
  name: 'UsersTab',

  data () {
    return {
      moment,

      loading: false,
      users: [],
      headers: [
        { title: 'ID', key: 'id' },
        { title: 'Name', key: 'name' },
        { title: 'Email', key: 'email' },
        { title: 'Created', key: 'created_at' },
        { title: '', key: 'actions', sortable: false, align: 'end' },
      ],

      dialog: {
        open: false,
        saving: false,
        form: {
          id      : '',
          name    : '',
          email   : '',
          password: '',
        },
      },
    };
  },

  methods: {
    loadUsers () {
      this.loading = true;

      return axios.get('/api/v1/users')
        .then(r => this.users = r.data)
        .catch(e => {
          toast(e.response?.data?.message || e.response?.statusText || 'Error', {type: 'error'});
          console.error(e);
        })
        .finally(() => this.loading = false);
    },

    dialogInit () {
      this.dialog.form = {
        id      : '',
        name    : '',
        email   : '',
        password: '',
      };
    },

    addUser () {
      this.dialogInit();
      this.dialog.open = true;
    },

    editUser (id) {
      return axios.get(`/api/v1/users/${id}`)
        .then(r => {
          this.dialog.form = {
            id      : r.data.id,
            name    : r.data.name || '',
            email   : r.data.email || '',
            password: '',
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
      const payload = {
        name : this.dialog.form.name.trim(),
        email: this.dialog.form.email.trim(),
      };

      if (!editing || this.dialog.form.password) {
        payload.password = this.dialog.form.password;
      }

      const url = editing ? `/api/v1/users/${this.dialog.form.id}` : '/api/v1/users';

      axios[editing ? 'put' : 'post'](url, payload)
        .then(() => {
          toast(editing ? 'User updated' : 'User created', { type: 'success' });
          this.loadUsers();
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

    deleteUser (id) {
      if (!confirm('Are you sure you want to delete this user?')) return;
      this.loading = true;

      axios.delete(`/api/v1/users/${id}`)
        .then(() => {
          toast('User deleted', { type: 'success' });
          this.loadUsers();
        })
        .catch(e => {
          toast(e.response?.data?.message || e.response?.statusText || 'Error', { type: 'error' });
          console.error(e);
        })
        .finally(() => this.loading = false);
    },
  },

  mounted () {
    this.loadUsers();
  },
};
</script>
