import { site } from "./site.ts";

import type { NavigationItem } from "../content-model/settings.ts";
export type { NavigationItem } from "../content-model/settings.ts";

const navigation: readonly NavigationItem[] = site.navigation;

export const desktopNavigation = {
    left: navigation.filter((item) => item.desktopSide === "left"),
    right: navigation.filter((item) => item.desktopSide === "right"),
};

export const mobileNavigation = navigation
    .filter((item) => item.path !== "/journal")
    .sort((a, b) => (a.mobileOrder ?? 9) - (b.mobileOrder ?? 9));

export const footerNavigation = navigation
    .filter((item) => item.footerOrder !== undefined)
    .sort((a, b) => (a.footerOrder ?? 0) - (b.footerOrder ?? 0));
