"use client";

import Link from "next/link";
import useSWR from "swr";
import { ROLE_ACTIONS } from "@/lib/role-home";
import { ROLES, type Category, type Item, type Page, type Tool } from "@/lib/types";
import { useMember } from "./app-shell";
import { ToolGrid } from "./tool-card";
import { ShareToolButton } from "./tool-dialog";
import { ErrorMessage, Loading } from "./ui";

export function Dashboard() {
  const { role } = useMember();

  return (
    <>
      <Welcome />
      <ToolSection
        title={`Most recommended for ${ROLES[role]}`}
        query={`recommended_for=${role}&sort=recommended&per_page=6`}
        empty="Nobody has recommended a tool for your role yet. Open a tool you like and recommend it."
      />
      <ToolSection title="Recently shared" query="per_page=6" empty="No tools have been shared yet." />
    </>
  );
}

function Welcome() {
  const { name, role } = useMember();
  const { data: categories } = useSWR<Item<Category[]>>("/categories");
  const actions = ROLE_ACTIONS[role].filter(
    ({ category }) => !category || categories?.data.some(({ slug }) => slug === category),
  );

  return (
    <section className="mb-10 rounded-lg bg-accent-soft p-5 sm:p-8">
      <h1 className="text-2xl font-semibold tracking-tight break-words sm:text-3xl">Welcome, {name}!</h1>
      <p className="mt-2 max-w-2xl">
        Your role is <strong className="font-semibold">{ROLES[role]}</strong>.{" "}
        {role === "owner"
          ? "You can manage every tool, the categories and people's roles."
          : "You can share, rate and recommend tools, and edit the ones you shared."}
      </p>
      <nav aria-label="Quick actions" className="mt-6 flex flex-wrap gap-3">
        <ShareToolButton />
        {actions.map(({ label, href }) => (
          <Link key={href} href={href} className="btn">
            {label}
          </Link>
        ))}
      </nav>
    </section>
  );
}

function ToolSection({ title, query, empty }: { title: string; query: string; empty: string }) {
  const { data, error } = useSWR<Page<Tool>, Error>(`/tools?${query}`);

  return (
    <section className="mb-10">
      <div className="mb-4 flex items-baseline justify-between gap-4">
        <h2 className="text-lg font-semibold">{title}</h2>
        <Link href={`/tools?${query.replace(/&?per_page=\d+/, "")}`} className="text-sm text-accent underline">
          See all
        </Link>
      </div>
      {data ? (
        data.data.length > 0 ? (
          <ToolGrid tools={data.data} />
        ) : (
          <p className="rounded-lg border border-dashed border-field p-6 text-muted">{empty}</p>
        )
      ) : error ? (
        <ErrorMessage>{error.message}</ErrorMessage>
      ) : (
        <Loading />
      )}
    </section>
  );
}
