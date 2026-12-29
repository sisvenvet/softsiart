"use client";

import Link from "next/link";
import useSWR from "swr";
import { ROLES, type Page, type Tool } from "@/lib/types";
import { useMember } from "./app-shell";
import { ToolGrid } from "./tool-card";
import { ErrorMessage, Loading, PageTitle } from "./ui";

export function Dashboard() {
  const { role } = useMember();

  return (
    <>
      <PageTitle
        action={
          <Link href="/tools/new" className="btn btn-primary">
            Share a tool
          </Link>
        }
      >
        For you
      </PageTitle>
      <ToolSection
        title={`Most recommended for ${ROLES[role]}`}
        query={`recommended_for=${role}&sort=recommended&per_page=6`}
        empty="Nobody has recommended a tool for your role yet. Open a tool you like and recommend it."
      />
      <ToolSection title="Recently shared" query="per_page=6" empty="No tools have been shared yet." />
    </>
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
          <p className="text-muted">{empty}</p>
        )
      ) : error ? (
        <ErrorMessage>{error.message}</ErrorMessage>
      ) : (
        <Loading />
      )}
    </section>
  );
}
