export const ROLES = {
  backend: "Backend",
  frontend: "Frontend",
  qa: "QA",
  designer: "Designer",
  project_manager: "Project manager",
  product_manager: "Product manager",
  data_scientist: "Data scientist",
  owner: "Owner",
} as const;

export const TOOL_TYPES = {
  tool: "Tool",
  library: "Library",
  application: "Application",
} as const;

export const DIFFICULTIES = {
  beginner: "Beginner",
  intermediate: "Intermediate",
  advanced: "Advanced",
} as const;

export type Role = keyof typeof ROLES;
export type ToolType = keyof typeof TOOL_TYPES;
export type Difficulty = keyof typeof DIFFICULTIES;

export type User = {
  id: number;
  name: string;
  email: string;
  role: Role | null;
};

export type Person = { id: number; name: string; role: Role | null };

export type Category = {
  id: number;
  name: string;
  slug: string;
  tools_count?: number;
};

/** A role a tool can be meant for, as stored in the database. */
export type ToolRole = { id: number; name: string; slug: string };

export type Tag = { id: number; name: string };

export type ToolImage = { id: number; name: string; url: string };

export type Recommendation = {
  id: number;
  roles: Role[];
  note: string | null;
  user?: Person;
  updated_at: string;
};

export type Tool = {
  id: number;
  name: string;
  type: ToolType;
  url: string;
  description: string;
  how_to_use: string | null;
  documentation_url: string | null;
  documentation: string | null;
  examples: string | null;
  /** Safe HTML made from the Markdown above. Missing in lists. */
  documentation_html?: string | null;
  examples_html?: string | null;
  video_url: string | null;
  difficulty: Difficulty | null;
  categories: Category[];
  roles: ToolRole[];
  tags: Tag[];
  images: ToolImage[];
  creator: Person | null;
  recommendations_count: number;
  recommended_for_my_role_count: number;
  my_recommendation: Recommendation | null;
  can: { update: boolean; delete: boolean };
  created_at: string;
};

export type Item<T> = { data: T };
export type Page<T> = {
  data: T[];
  meta: { current_page: number; last_page: number; total: number };
};
