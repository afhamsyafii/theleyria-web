import raw from "../data/site.json";
import { validateSettings } from "../content-model/settings.ts";

export const site = validateSettings(raw);
