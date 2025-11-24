<template>
  <v-app>
    <v-main class="pa-6">
      <v-container class="py-8 d-flex justify-center">
        <div style="width: 100%; max-width: 1200px;">
          <v-card elevation="2">
            <v-card-title class="d-flex align-center justify-space-between">
              <div>
                <div class="text-h5 font-weight-bold">Library Tracker</div>
                <div class="text-caption text-medium-emphasis">Technical Assessment</div>
              </div>
              <div class="d-flex align-center ga-3">
                <v-chip
                  v-if="currentUser"
                  size="small"
                  variant="tonal"
                  color="primary"
                  class="text-caption"
                >
                  Signed in as {{ currentUser.name }}
                </v-chip>
                <v-btn
                  size="small"
                  :loading="authLoading"
                  variant="outlined"
                  color="primary"
                  @click="currentUser ? logout() : openLoginDialog()"
                >
                  {{ currentUser ? 'Logout' : 'Login' }}
                </v-btn>
              </div>
            </v-card-title>

            <v-divider></v-divider>

            <v-tabs v-model="tab" grow class="px-4" :disabled="!currentUser">
              <v-tab value="authors" prepend-icon="mdi-account">Authors</v-tab>
              <v-tab value="books" prepend-icon="mdi-book-open-page-variant">Books</v-tab>
              <v-tab value="loans" prepend-icon="mdi-book-arrow-right">Loans</v-tab>
              <v-tab value="users" prepend-icon="mdi-account-multiple">Users</v-tab>
            </v-tabs>

            <template v-if="currentUser">
              <v-window v-model="tab" class="pa-4">
                <v-window-item value="authors">
                  <AuthorsTab />
                </v-window-item>

                <v-window-item value="books">
                  <BooksTab />
                </v-window-item>

                <v-window-item value="loans">
                  <LoansTab />
                </v-window-item>

                <v-window-item value="users">
                  <UsersTab />
                </v-window-item>
              </v-window>
            </template>
            <v-sheet
              v-else
              class="pa-10 text-center text-medium-emphasis"
              color="transparent"
            >
              <v-icon icon="mdi-lock" size="48" class="mb-4" />
              <div class="text-h6 mb-2">Please sign in to manage the library.</div>
              <div class="text-body-2 mb-4">Use the Login button above with any seeded user account.</div>
              <v-btn color="primary" @click="openLoginDialog()">Login</v-btn>
            </v-sheet>
          </v-card>
        </div>
      </v-container>
    </v-main>
    <!-- Login Dialog -->
    <v-dialog v-model="loginDialog.open" max-width="480">
      <v-card>
        <v-card-title class="text-h6">Sign In</v-card-title>
        <v-card-text>
          <v-form @submit.prevent="performLogin">
            <v-text-field
              label="Email"
              v-model.trim="loginDialog.form.email"
              type="email"
              autocomplete="email"
              class="mb-4"
            />
            <v-text-field
              label="Password"
              v-model="loginDialog.form.password"
              type="password"
              autocomplete="current-password"
            />
            <button type="submit" class="d-none" />
          </v-form>
        </v-card-text>
        <v-card-actions class="justify-end">
          <v-btn variant="text" @click="closeLoginDialog" :disabled="loginDialog.loading">Cancel</v-btn>
          <v-btn color="primary" :loading="loginDialog.loading" @click="performLogin">Sign In</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </v-app>
</template>

<script>
import AuthorsTab from './components/AuthorsTab.vue'
import BooksTab from './components/BooksTab.vue'
import LoansTab from './components/LoansTab.vue'
import UsersTab from './components/UsersTab.vue'
import axios from 'axios'
import { toast } from 'vue3-toastify'

export default {
  name: 'App',

  components: {
    AuthorsTab,
    BooksTab,
    LoansTab,
    UsersTab,
  },

  data () {
    return {
      tab: 'authors',
      currentUser: null,
      authLoading: false,
      loginDialog: {
        open: false,
        loading: false,
        form: {
          email   : '',
          password: '',
        },
      },
    };
  },

  methods: {
    openLoginDialog () {
      this.loginDialog.open = true;
    },

    closeLoginDialog () {
      this.loginDialog.open = false;
      this.loginDialog.form.email = '';
      this.loginDialog.form.password = '';
    },

    async performLogin () {
      if (this.loginDialog.loading) return;
      this.loginDialog.loading = true;

      try {
        await axios.get('/sanctum/csrf-cookie');

        const { data } = await axios.post('/api/login', {
          email   : this.loginDialog.form.email.trim(),
          password: this.loginDialog.form.password,
        });

        this.currentUser = data;
        toast(`Signed in as ${data.name}`, { type: 'success' });
        this.closeLoginDialog();
      } catch (error) {
        const message = error.response?.data?.message || 'Login failed';
        toast(message, { type: 'error' });
        console.error(error);
      } finally {
        this.loginDialog.loading = false;
      }
    },

    fetchCurrentUser () {
      this.authLoading = true;
      axios.get('/api/user')
        .then(({ data }) => {
          this.currentUser = data;
        })
        .catch(() => {
          this.currentUser = null;
        })
        .finally(() => {
          this.authLoading = false;
        });
    },

    logout () {
      if (this.authLoading) return;
      this.authLoading = true;

      axios.post('/api/logout')
        .then(() => {
          toast('Signed out', { type: 'info' });
        })
        .catch(error => {
          console.error(error);
          toast(error.response?.data?.message || 'Error signing out', { type: 'error' });
        })
        .finally(() => {
          this.currentUser = null;
          this.authLoading = false;
        });
    },
  },

  mounted () {
    this.fetchCurrentUser();
  },
};
</script>
