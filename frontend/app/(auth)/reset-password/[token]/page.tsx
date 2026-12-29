import type { Metadata } from "next";
import { Suspense } from "react";
import { ResetPassword } from "@/components/password-reset";
import { Loading } from "@/components/ui";

export const metadata: Metadata = {
  title: "Set a new password",
  // The address contains the reset token, so never pass it on to other sites.
  referrer: "same-origin",
};

export default function Page() {
  return (
    <Suspense fallback={<Loading />}>
      <ResetPassword />
    </Suspense>
  );
}
