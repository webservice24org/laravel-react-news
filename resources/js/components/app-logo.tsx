import { usePage } from '@inertiajs/react';

import AppLogoIcon from './app-logo-icon';
export default function AppLogo() {
    const { logos, seo, name } = usePage().props as {
        logos?: { dashboard?: { path?: string | null; alt?: string | null } | null } | null;
        seo?: { site_name?: string | null } | null;
        name?: string | null;
    };
    const siteName = seo?.site_name?.trim() || name?.trim() || 'The Hill Express';
    const dashboardLogo = logos?.dashboard;
    
    return (
        <>
            <div className="flex aspect-square size-8 items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground">
                <AppLogoIcon className="size-5 fill-current text-white dark:text-black" />
            </div>
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="mb-0.5 truncate leading-tight font-semibold">
                    {dashboardLogo?.path ? (
                        <img
                            src={dashboardLogo.path}
                            alt={dashboardLogo.alt || siteName}
                            className="h-10 w-auto object-contain"
                        />
                    ) : (
                        <span className="font-bold text-xl">
                            {siteName}
                        </span>
                    )}
                </span>
            </div>
        </>
    );
}
