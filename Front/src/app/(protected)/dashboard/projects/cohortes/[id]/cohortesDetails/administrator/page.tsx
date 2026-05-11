"use client";

import GestionFooter from "@/components/GestionFooter";
import { getCohortById } from "@/services/cohorte";
import { HomeOutlined } from "@ant-design/icons";
import { useQuery } from "@tanstack/react-query";
import { Breadcrumb } from "antd";
import Link from "next/link";
import { useRouter } from "next/navigation";
import React from "react";
import { useIntl } from "react-intl";

const Page = ({ params }: any) => {
  const router = useRouter();
  const intl = useIntl();
  const { data: cohort } = useQuery({
    queryKey: ["cohortDetails", params.id],
    queryFn: () => getCohortById(params.id),
    enabled: !!params.id,
  });

  return (
    <div>
      <p>
        <Breadcrumb separator=">">
          <Breadcrumb.Item href="/">
            <HomeOutlined className="fs-6" />
          </Breadcrumb.Item>

          <Breadcrumb.Item>
            <Link href="/dashboard/projects/cohortes" className="breadcrumb-link">
              {intl.formatMessage({ id: 'cohortDetails.breadcrumb' })}
            </Link>
          </Breadcrumb.Item>
          <Breadcrumb.Item>
            <Link
              href={`/dashboard/projects/cohortes/${params.id}/cohortesDetails`}
              className="breadcrumb-link"
            >
              {cohort?.name}
            </Link>
          </Breadcrumb.Item>

          <Breadcrumb.Item>
            <span
              className="breadcrumb-current"
            >
              Administration
            </span>
          </Breadcrumb.Item>

        </Breadcrumb>
      </p>
      <GestionFooter cohorteId={params.id} />
    </div>
  );
};

export default Page;
