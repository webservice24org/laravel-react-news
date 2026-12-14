declare function route(

  name: string,

  params?: any

): string


import { Link, usePage } from '@inertiajs/react';
import { 
  SquarePlay, TvMinimalPlay, FilePlus, Megaphone, ChartColumnDecreasing,
  ChartNoAxesCombined, ChartNetwork, Settings, RadioTower, Mails, Wrench, 
  SquareMenu, MapPinCheckInside, MapPinCheck, MapPinHouse, UserRoundPlus, 
  ChartColumnStacked, UserRound, BookOpen, LayoutGrid, Users, 
   BookText, BookAudio, BrickWall, Tag, Mail, Image, 
  BetweenHorizontalStart, Waypoints, House, LayoutTemplate,
  Share2, ShieldCheck
} from 'lucide-react';

//import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
  Sidebar,
  SidebarContent,
  SidebarFooter,
  SidebarHeader,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';

import AppLogo from './app-logo';

// Helper type for nav configuration
export interface SidebarNavItem {
  title: string;
  icon?: any;
  href?: string;
  routeName?: string;
  permission?: string;
  items?: {
    title: string;
    icon?: any;
    href?: string;
    routeName?: string;
    permission?: string;
  }[];
  target?: string;
  rel?: string;
}

const mainNavItems: SidebarNavItem[] = [
    {
    title: "Dashboard",
      permission: 'dashboard.view',
    href: dashboard().url, // Or dashboard().toString()
    routeName: "admin.dashboard",
    icon: LayoutGrid,
  },
    {
    title: "Visit Home",
    href: "/",
    icon: House,
    target: "_blank",
    rel: "noopener noreferrer", // Recommended security best practice for external/new tab links
  },
  {
    title: "User Management",
    icon: Users,
    items: [
      {
        title: "Users",
      permission: 'users.manage',
        icon: UserRoundPlus,
        href: route("admin.users.index"),
        routeName: "admin.users.*",
      },
      {
        title: "Roles & Permissions",
        permission: 'roles.manage',
        icon: ShieldCheck,
        href: route("admin.roles.index"),
        routeName: "admin.roles.*",
      },
      {
        title: "Author Analytics",
      permission: 'analytics.view',
        icon: UserRound,
        href: route("admin.authors.analytics"),
        routeName: "admin.authors.analytics",
      },
    ],
  },
  {
    title: "News Management",
    icon: BookText,
    items: [
      {
        title: "News Posts",
      permission: 'news.posts.view',
        icon: LayoutGrid,
        href: route("admin.news-posts.index"),
        routeName: "admin.news-posts.index",
      },
      {
        title: "Add News Post",
      permission: 'news.posts.create',
        icon: FilePlus,
        href: route("admin.news-posts.create"),
        routeName: "admin.news-posts.create",
      },
      {
        title: "Categories",
      permission: 'taxonomy.manage',
        icon: ChartColumnStacked,
        href: route("admin.categories.index"),
        routeName: "admin.categories.*",
      },
      {
        title: "Sub Categories",
      permission: 'taxonomy.manage',
        icon: ChartColumnDecreasing,
        href: route("admin.subcategories.index"),
        routeName: "admin.subcategories.*",
      },
      {
        title: "Tags",
      permission: 'taxonomy.manage',
        icon: Tag,
        href: route("admin.tags.index"),
        routeName: "admin.tags.*",
      },
      {
        title: "Fallback Image",
      permission: 'frontend.manage',
        icon: Image,
        href: route("admin.fallback-image.index"),
        routeName: "admin.fallback-image.*",
      },
      {
          title: 'Comments Modaration',
      permission: 'comments.moderate',
          icon: Mails,
          href: route('admin.news-comments.index'),
          routeName: "admin.news-comments.*",
      },
    ],
  },
  {
    title: "Video News",
    icon: TvMinimalPlay,
    items: [
      {
        title: "Video Posts",
      permission: 'videos.manage',
        icon: SquarePlay,
        href: route("admin.video-posts.index"),
        routeName: "admin.video-posts.*",
      },
      {
        title: "Video Categories",
      permission: 'videos.manage',
        icon: ChartColumnStacked,
        href: route("admin.video-categories.index"),
        routeName: "admin.video-categories.*",
      },
    ],
  },
  {
    title: "Location Management",
    icon: BrickWall,
    items: [
      {
        title: "Divisions",
      permission: 'locations.manage',
        icon: MapPinHouse,
        href: route("admin.divisions.index"),
        routeName: "admin.divisions.*",
      },
      {
        title: "Districts",
      permission: 'locations.manage',
        icon: MapPinCheckInside,
        href: route("admin.districts.index"),
        routeName: "admin.districts.*",
      },
      {
        title: "Upazilas",
      permission: 'locations.manage',
        icon: MapPinCheck,
        href: route("admin.upazilas.index"),
        routeName: "admin.upazilas.*",
      },
      {
        title: "Unions",
      permission: 'locations.manage',
        icon: MapPinHouse,
        href: route("admin.unions.index"),
        routeName: "admin.unions.*",
      },
    ],
  },
  {
    title: "Frontend Settings",
    icon: Settings,
    items: [
      {
        title: "Homepage Designs",
      permission: 'frontend.manage',
        icon: LayoutTemplate,
        href: route("admin.homepage-designs.index"),
        routeName: "admin.homepage-designs.*",
      },
      {
        title: "Magazine Editions",
      permission: 'magazine.manage',
        icon: BookOpen,
        href: route("admin.magazine-workspace.index"),
        routeName: "admin.magazine-workspace.*",
      },
      {
        title: "Home Page Builder",
      permission: 'frontend.manage',
        icon: House,
        href: route("admin.homepage-builder"),
        routeName: "admin.homepage-builder",
      },
      {
        title: "Menu Management",
      permission: 'frontend.manage',
        icon: SquareMenu,
        href: route("admin.menus"),
        routeName: "admin.menus",
      },
      {
        title: "Logo Settings",
      permission: 'frontend.manage',
        icon: Image,
        href: route("admin.logos.index"),
        routeName: "admin.logos.*",
      },
      {
        title: "Frontend Settings",
      permission: 'frontend.manage',
        icon: Wrench,
        href: route("admin.frontend-settings.edit"),
        routeName: "admin.frontend-settings.*",
      },
      {
        title: "Single News Settings",
        permission: 'frontend.manage',
        icon: BookText,
        href: route("admin.single-news-settings.edit"),
        routeName: "admin.single-news-settings.*",
      },
      {
          title: "Header Designs",
      permission: 'frontend.manage',
          href: route("admin.header-designs.index"),
          icon: LayoutTemplate,
          routeName:"asmin.header-designs.index"
      },
      {
          title: "Lead Designs",
      permission: 'frontend.manage',
          href: route("admin.lead-designs.index"),
          icon: LayoutTemplate,
          routeName:"asmin.lead-designs.*"
      },
      {
        title: "Fallback Image",
      permission: 'frontend.manage',
        icon: Image,
        href: route("admin.fallback-image.index"),
        routeName: "admin.fallback-image.*",
      },

    ],
  },
  {
    title: "Communication",
    icon: Mail,
    items: [
      {
        title: "Mail Configuration",
      permission: 'settings.manage',
        icon: Mails,
        href: route("admin.mail-config.index"),
        routeName: "admin.mail-config.*",
      },
      {
        title: "Social Connections",
      permission: 'settings.manage',
        icon: RadioTower,
        href: route("admin.social-connections.index"),
        routeName: "admin.social-connections.*",
      },
    ],
  },
  {
    title: "Analytics",
    icon: LayoutGrid,
    items: [
      {
        title: "Analytics Configuration",
      permission: 'analytics.view',
        icon: ChartNetwork,
        href: route("admin.analytics-config.index"),
        routeName: "admin.analytics-config.*",
      },
      {
        title: "Analytics Dashboard",
      permission: 'analytics.view',
        icon: ChartNoAxesCombined,
        href: route("admin.analytics.dashboard"),
        routeName: "admin.analytics.dashboard",
      },
      {
        title: "Pro Analytics",
      permission: 'analytics.view',
        icon: ChartNetwork,
        href: route("admin.pro.analytics.dashboard"),
        routeName: "admin.pro.analytics.dashboard",
      },
    ],
  },
  {
    title: "Advertisements",
      permission: 'ads.manage',
    icon: Megaphone,
    href: route("admin.advertisements.index"),
    routeName: "admin.advertisements.*",
  },
  {
    title: "Office Information",
      permission: 'settings.manage',
    icon: BookAudio,
    href: route("admin.office-info.index"),
    routeName: "admin.office-info.*",
  },
  {
    title: "Pages",
      permission: 'pages.manage',
    icon: BookOpen,
    href: route("admin.pages.index"),
    routeName: "admin.pages.*",
  },
  {
    title: "SEO Settings",
      permission: 'seo.manage',
    icon: BetweenHorizontalStart,
    href: route("admin.settings.seo"),
    routeName: "admin.settings.seo",
  },
  {
    title: "Social Cards",
      permission: 'seo.manage',
    icon: Share2,
    href: route("admin.social-card-templates.index"),
    routeName: "admin.social-card-templates.*",
  },
  {
    title: "Clear Cache",
      permission: 'system.manage',
    icon: Waypoints,
    href: route("admin.system.cache.clear"),
    routeName: "admin.system.cache.clear",
  },
];

export function AppSidebar() {
  return (
    <Sidebar collapsible="icon" variant="inset">
      <SidebarHeader>
        <SidebarMenu>
          <SidebarMenuItem>
            <SidebarMenuButton size="lg" asChild>
              <Link href={dashboard()} prefetch>
                <AppLogo />
              </Link>
            </SidebarMenuButton>
          </SidebarMenuItem>
        </SidebarMenu>
      </SidebarHeader>

      <SidebarContent>
        <NavMain items={mainNavItems} />
      </SidebarContent>

      <SidebarFooter>
        <NavUser />
      </SidebarFooter>
    </Sidebar>
  );
}