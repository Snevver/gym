import { computed, reactive, ref } from "vue";
import axios from "axios";
import { dateKey } from "./useDates";
import { shrinkPhoto } from "./usePhoto";

// One shared store for the whole page, so home, calendar and training days always agree.
const schemes = ref([]);
const schemesLoaded = ref(false);
const total = ref(null);
const gymDays = reactive(new Set());
const loadedMonths = reactive(new Set());
const toggling = reactive(new Set());
const errorKey = ref(null);
const today = ref(dateKey(new Date()));

let errorTimer = null;
const fail = (key, error) => {
    console.error(key, error);
    errorKey.value = key;
    clearTimeout(errorTimer);
    errorTimer = setTimeout(() => (errorKey.value = null), 5000);
};

/** Runs a request; shows an error and returns null when it fails. `invalidKey` is for input the server refuses. */
const attempt = async (key, request, invalidKey = key) => {
    try {
        const response = await request();
        return response.data ?? true;
    } catch (error) {
        fail(error.response?.status === 422 ? invalidKey : key, error);
        return null;
    }
};

const monthKey = (key) => key.slice(0, 7);

const loadSchemes = async () => {
    const data = await attempt("load", () => axios.get("/api/training-schemes"));
    if (data) {
        schemes.value = data;
        schemesLoaded.value = true;
    }
};

const loadStats = async () => {
    const data = await attempt("load", () => axios.get("/api/gym-logs/stats"));
    if (data) total.value = data.total_workouts;
};

const loadMonth = async (year, month) => {
    const key = monthKey(dateKey(new Date(year, month, 1)));
    if (loadedMonths.has(key)) return;
    const data = await attempt("load", () =>
        axios.get("/api/gym-logs", { params: { year, month: month + 1 } }),
    );
    if (data) {
        data.forEach((day) => gymDays.add(day));
        loadedMonths.add(key);
    }
};

const toggleDay = async (key) => {
    if (toggling.has(key) || !loadedMonths.has(monthKey(key))) return;
    toggling.add(key);
    const data = await attempt("save", () => axios.post("/api/gym-logs/toggle", { date: key }));
    if (data) {
        const added = data.status === "added";
        const changed = added !== gymDays.has(key);
        added ? gymDays.add(key) : gymDays.delete(key);
        if (changed && total.value !== null) total.value += added ? 1 : -1;
    }
    toggling.delete(key);
};

const countMonth = (key) => [...gymDays].filter((day) => monthKey(day) === monthKey(key)).length;

const todayLogged = computed(() => gymDays.has(today.value));

/** The app can stay open past midnight; call when it comes back into view. */
const refreshToday = () => {
    const now = new Date();
    today.value = dateKey(now);
    loadMonth(now.getFullYear(), now.getMonth());
};

// Weights: show the new value at once and save in order. Fast taps while a save is
// running collapse into one follow-up save, so the last tap always wins.
const saving = new Map();

const applyWeight = (id, weight) => {
    schemes.value.forEach((scheme) =>
        scheme.exercises.forEach((exercise) => {
            if (exercise.id === id) exercise.current_weight = weight;
        }),
    );
};

const setWeight = async (exercise, value) => {
    const id = exercise.id;
    const weight = Math.round(Math.min(999999, Math.max(0, value)) * 100) / 100;
    const before = Number(exercise.current_weight ?? 0);
    applyWeight(id, weight);

    const running = saving.get(id);
    if (running) {
        running.wanted = weight;
        return;
    }

    const job = { wanted: weight, saved: before };
    saving.set(id, job);
    while (job.wanted !== job.saved) {
        const target = job.wanted;
        const data = await attempt("save", () =>
            axios.post(`/api/exercises/${id}/weight`, { current_weight: target }),
        );
        if (!data) {
            applyWeight(id, job.saved);
            break;
        }
        job.saved = target;
    }
    saving.delete(id);
};

const createScheme = async (name) => {
    const data = await attempt("save", () => axios.post("/api/training-schemes", { name }));
    if (data) await loadSchemes();
    return data;
};

const renameScheme = async (id, name) => {
    const data = await attempt("save", () => axios.post(`/api/training-schemes/${id}`, { name }));
    if (data) await loadSchemes();
    return data;
};

const deleteScheme = async (id) => {
    const data = await attempt("save", () => axios.delete(`/api/training-schemes/${id}`));
    if (data) await loadSchemes();
    return data;
};

const moveScheme = async (id, step) => {
    const order = schemes.value.slice();
    const from = order.findIndex((scheme) => scheme.id === id);
    const to = from + step;
    if (from < 0 || to < 0 || to >= order.length) return;
    order.splice(to, 0, order.splice(from, 1)[0]);
    schemes.value = order;
    const data = await attempt("save", () =>
        axios.post("/api/training-schemes/reorder", { ordered_ids: order.map((scheme) => scheme.id) }),
    );
    if (!data) await loadSchemes();
};

const loadExercises = () => attempt("load", () => axios.get("/api/exercises"));

const loadExercise = (id) => attempt("load", () => axios.get(`/api/exercises/${id}`));

/** Names of the training days an exercise is in. */
const daysOf = (id) =>
    schemes.value
        .filter((scheme) => scheme.exercises.some((exercise) => exercise.id === id))
        .map((scheme) => scheme.name)
        .join(", ");

const createExercise = (values) => attempt("save", () => axios.post("/api/exercises", values), "exercise_name");

/** Sends only what changed, so a rename never puts back an older weight. */
const updateExercise = async (exercise, { name, current_weight, per_hand }) => {
    const changes = {};
    if (name !== exercise.name) changes.name = name;
    if (current_weight !== Number(exercise.current_weight ?? 0)) changes.current_weight = current_weight;
    if (per_hand !== exercise.per_hand) changes.per_hand = per_hand;
    if (!Object.keys(changes).length) return true;
    const data = await attempt("save", () => axios.post(`/api/exercises/${exercise.id}`, changes), "exercise_name");
    if (data) await loadSchemes();
    return data;
};

const deleteExercise = async (id) => {
    const data = await attempt("save", () => axios.delete(`/api/exercises/${id}`));
    if (data) await loadSchemes();
    return data;
};

const addExercise = async (schemeId, exerciseId) => {
    const data = await attempt("save", () =>
        axios.post(`/api/training-schemes/${schemeId}/exercises`, { exercise_id: exerciseId }),
    );
    if (data) await loadSchemes();
    return data;
};

const removeExercise = async (schemeId, exerciseId) => {
    const data = await attempt("save", () =>
        axios.delete(`/api/training-schemes/${schemeId}/exercises/${exerciseId}`),
    );
    if (data) await loadSchemes();
    return data;
};

const loadBodyWeights = () => attempt("load", () => axios.get("/api/body-weights"));

/** Saves today's body weight; returns the same overview as loadBodyWeights. */
const saveBodyWeight = (weight) =>
    attempt("save", () => axios.post("/api/body-weights", { date: dateKey(new Date()), weight }), "body_weight");

const loadProgressPhotos = () => attempt("load", () => axios.get("/api/progress-photos"));

/** Saves this month's photo and returns all of them. */
const saveProgressPhoto = async (file) => {
    const form = new FormData();
    try {
        form.append("photo", await shrinkPhoto(file), "photo.jpg");
    } catch (error) {
        fail("photo", error);
        return null;
    }
    form.append("date", dateKey(new Date()));
    return attempt("save", () => axios.post("/api/progress-photos", form), "photo");
};

const deleteProgressPhoto = (id) => attempt("save", () => axios.delete(`/api/progress-photos/${id}`));

/** Null removes the goal. Returns the same overview as loadBodyWeights. */
const saveGoalWeight = (goal) => attempt("save", () => axios.post("/api/body-weights/goal", { goal }), "body_weight");

export const useGym = () => ({
    schemes,
    schemesLoaded,
    total,
    gymDays,
    loadedMonths,
    toggling,
    errorKey,
    today,
    todayLogged,
    refreshToday,
    loadSchemes,
    loadStats,
    loadMonth,
    toggleDay,
    countMonth,
    setWeight,
    createScheme,
    renameScheme,
    deleteScheme,
    moveScheme,
    loadExercises,
    loadExercise,
    daysOf,
    createExercise,
    updateExercise,
    deleteExercise,
    addExercise,
    removeExercise,
    loadBodyWeights,
    saveBodyWeight,
    loadProgressPhotos,
    saveProgressPhoto,
    deleteProgressPhoto,
    saveGoalWeight,
});
