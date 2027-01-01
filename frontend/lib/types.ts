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

export const TOOL_STATUSES = {
  pending: "Pending",
  approved: "Approved",
  rejected: "Rejected",
} as const;

export type Role = keyof typeof ROLES;
export type ToolStatus = keyof typeof TOOL_STATUSES;
export type ToolType = keyof typeof TOOL_TYPES;
export type Difficulty = keyof typeof DIFFICULTIES;

export const TWO_FACTOR_METHODS = {
  email: "Email",
  app: "Google Authenticator",
  telegram: "Telegram",
} as const;

export type TwoFactorMethod = keyof typeof TWO_FACTOR_METHODS;

export type User = {
  id: number;
  name: string;
  email: string;
  role: Role | null;
  /** How this person gets sign-in codes. */
  two_factor: TwoFactorMethod;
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

export type Comment = {
  id: number;
  body: string;
  user?: Person;
  can: { delete: boolean };
  created_at: string;
};

export type Tool = {
  id: number;
  name: string;
  type: ToolType;
  /** Until a tool is approved, only its creator and owners see it. */
  status: ToolStatus;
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
  ratings_count: number;
  /** From 1 to 5, or null until someone rates the tool. */
  average_rating: number | null;
  my_rating: number | null;
  can: { update: boolean; delete: boolean; review: boolean };
  created_at: string;
};

export type Activity = {
  id: number;
  action:
    | "tool_created"
    | "tool_updated"
    | "tool_deleted"
    | "tool_approved"
    | "tool_rejected"
    | "category_created"
    | "category_renamed"
    | "category_deleted"
    | "role_changed"
    | "email_changed"
    | "account_deleted";
  subject: string;
  details: string | null;
  /** The address of a deleted account, or the one before a change. */
  email: string | null;
  /** Missing when the tool was deleted. */
  tool_id: number | null;
  user: Person | null;
  created_at: string;
};

export type Item<T> = { data: T };
export type Page<T> = {
  data: T[];
  meta: { current_page: number; last_page: number; total: number };
};
