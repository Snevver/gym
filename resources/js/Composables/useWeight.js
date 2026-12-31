import { useI18n } from "vue-i18n";

/** Weights in the reader's own notation: 72.5 in English, 72,5 in Dutch. */
export const useWeight = () => {
    const { locale, t } = useI18n();

    const format = (value) =>
        Number(value ?? 0).toLocaleString(locale.value, { maximumFractionDigits: 2, useGrouping: false });

    /** Accepts a comma or a point; null when it is not a weight. */
    const parse = (text) => {
        const clean = String(text).trim().replace(",", ".");
        const value = Number(clean);
        return clean === "" || !Number.isFinite(value) || value < 0 ? null : value;
    };

    /** "kg", or "kg per hand" for dumbbells and the like. */
    const unit = (exercise) => (exercise.per_hand ? `kg ${t("exercise.per_hand_short")}` : "kg");

    return { format, parse, unit };
};
