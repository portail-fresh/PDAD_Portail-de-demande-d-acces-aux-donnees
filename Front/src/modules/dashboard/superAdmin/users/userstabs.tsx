"use client";

import { Tabs } from "antd";
import { useRouter } from "next/navigation";
import { useIntl } from "react-intl";
import Listadmins from "../gestionAdmin/listAdmins";
import ListUsers from "./listUsers";

const UsersTabs = () => {
  const intl = useIntl();
  const router = useRouter();

  const items = [
    {
      key: "admins",
      label: intl.formatMessage({ id: "adminList.title" }),
      children: <Listadmins />,
    },
    {
      key: "users",
      label: intl.formatMessage({ id: "usersList.title" }),
      children: <ListUsers />,
    },
  ];

  const handleTabChange = () => {
    router.replace(`/dashboard/superAdmin/users`);
  };

  return (
    <div className="users-tabs">
      <Tabs
        defaultActiveKey="admins"
        items={items}
        type="card"
        animated
        centered
        onChange={handleTabChange}
      />
    </div>
  );
};

export default UsersTabs;
