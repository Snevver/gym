export const pad = (n) => String(n).padStart(2, "0");

/** Local calendar date as YYYY-MM-DD (never via toISOString, which is UTC). */
export const dateKey = (date) =>
    `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;

/** Monday-first weekday index. */
export const weekday = (date) => (date.getDay() + 6) % 7;

export const DAY_KEYS = ["mon", "tue", "wed", "thu", "fri", "sat", "sun"];
