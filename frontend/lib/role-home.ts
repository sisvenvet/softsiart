import type { Role } from "./types";

/** A dashboard button. Buttons with a category are shown only while that category exists. */
export type RoleAction = { label: string; href: string; category?: string };

const inCategory = (category: string, label: string): RoleAction => ({
  label,
  href: `/tools?category=${category}`,
  category,
});

/** What each role sees on its dashboard. Add new role-specific buttons here. */
export const ROLE_ACTIONS: Record<Role, RoleAction[]> = {
  backend: [
    inCategory("coding", "Coding tools"),
    { label: "Libraries", href: "/tools?type=library" },
  ],
  frontend: [inCategory("coding", "Coding tools"), inCategory("design", "Design tools")],
  qa: [inCategory("testing", "Testing tools"), inCategory("automation", "Automation tools")],
  designer: [inCategory("design", "Design tools"), inCategory("research", "Research tools")],
  project_manager: [inCategory("planning", "Planning tools"), inCategory("writing", "Writing tools")],
  product_manager: [inCategory("research", "Research tools"), inCategory("planning", "Planning tools")],
  data_scientist: [inCategory("research", "Research tools"), inCategory("coding", "Coding tools")],
  owner: [
    { label: "Review tools", href: "/admin?status=pending" },
    { label: "Manage people and roles", href: "/admin/users" },
    { label: "Manage categories", href: "/admin/categories" },
  ],
};
