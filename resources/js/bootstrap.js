import axios from "axios";

window.axios = axios;

axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";

// Axios sends the CSRF token from the XSRF-TOKEN cookie, which Laravel renews on every response.
// The installed app can stay open for days, so the session may be gone by the next tap:
// fetch a new token once and try again. When the login itself is gone, go to the login page.
axios.interceptors.response.use(undefined, async (error) => {
    const { config, response } = error;

    if (response?.status === 419 && !config.retried) {
        await axios.get("/inchecken");
        return axios({ ...config, retried: true });
    }
    if (response?.status === 401) {
        window.location.href = "/inchecken";
    }

    throw error;
});
