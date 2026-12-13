import { Link, usePage } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';

import {
  Collapsible,
  CollapsibleContent,
  CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
  SidebarGroup,
  SidebarGroupLabel,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
  SidebarMenuSub,
  SidebarMenuSubButton,
  SidebarMenuSubItem,
} from '@/components/ui/sidebar';

declare function route(name?: string, params?: any): any;

interface NavigationPageProps extends Record<string, unknown> {
  auth?: {
    permissions?: string[];
  };
}

export function NavMain({ items }: { items: any[] }) {
  const { url, props } = usePage<NavigationPageProps>();
  const permissions = props.auth?.permissions ?? [];
  const canSee = (item: any) => !item.permission || permissions.includes(item.permission);
  const visibleItems = items.reduce((visible: any[], item: any) => {
    if (!canSee(item)) return visible;

    const children = item.items?.filter((subItem: any) => canSee(subItem));
    if (item.items && children.length === 0) return visible;

    visible.push(item.items ? { ...item, items: children } : item);
    return visible;
  }, []);

  // Helper to check active state
  const isItemActive = (item: any) => {
    // Check Ziggy route if available
    if (item.routeName && typeof route === 'function') {
      try {
        if (route().current(item.routeName)) return true;
      } catch (e) {
        // Fallback to URL matching if route() fails
      }
    }

    // Fallback: Check standard URL path matching
    if (!item.href) return false;
    if (item.href === '/' && url === '/') return true;
    if (item.href !== '/' && url.startsWith(item.href)) return true;

    return false;
  };

  return (
    <SidebarGroup>
      <SidebarGroupLabel>Navigation</SidebarGroupLabel>
      <SidebarMenu>
        {visibleItems.map((item) => {
          const hasChildren = item.items && item.items.length > 0;
          const isParentActive = hasChildren && item.items.some((subItem: any) => isItemActive(subItem));
          const isSingleActive = !hasChildren && isItemActive(item);

          // If item has children, render collapsible sub-menu
          if (hasChildren) {
            return (
              <Collapsible
                key={item.title}
                asChild
                defaultOpen={isParentActive}
                className="group/collapsible"
              >
                <SidebarMenuItem>
                  <CollapsibleTrigger asChild>
                    <SidebarMenuButton tooltip={item.title} isActive={isParentActive}>
                      {item.icon && <item.icon />}
                      <span>{item.title}</span>
                      <ChevronRight className="ml-auto transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90" />
                    </SidebarMenuButton>
                  </CollapsibleTrigger>
                  <CollapsibleContent>
                    <SidebarMenuSub>
                      {item.items.map((subItem: any) => {
                        const active = isItemActive(subItem);
                        return (
                          <SidebarMenuSubItem key={subItem.title}>
                            <SidebarMenuSubButton asChild isActive={active}>
                              <Link href={subItem.href}>
                                {subItem.icon && <subItem.icon className="h-4 w-4 mr-2" />}
                                <span>{subItem.title}</span>
                              </Link>
                            </SidebarMenuSubButton>
                          </SidebarMenuSubItem>
                        );
                      })}
                    </SidebarMenuSub>
                  </CollapsibleContent>
                </SidebarMenuItem>
              </Collapsible>
            );
          }

          // Render single top-level item
          return (
            <SidebarMenuItem key={item.title}>
              <SidebarMenuButton asChild tooltip={item.title} isActive={isSingleActive}>
                <Link href={item.href}>
                  {item.icon && <item.icon />}
                  <span>{item.title}</span>
                </Link>
              </SidebarMenuButton>
            </SidebarMenuItem>
          );
        })}
      </SidebarMenu>
    </SidebarGroup>
  );
}