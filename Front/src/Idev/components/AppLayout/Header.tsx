"use client";

import { useAuth } from "@/contexts/AuthContext";
import { useLocale } from "@/contexts/LocaleContext";
import { isPublicRoute } from "@/Idev/constants/AppConst";
import { useFormatName, useIsTabletOrLess } from "@/Idev/helpers/commun";
import { HomeOutlined, MenuOutlined } from "@ant-design/icons";
import { Button, Dropdown, Layout } from "antd";
import Image from "next/image";
import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useIntl } from "react-intl";
import { useState, useRef, useEffect } from "react";


const { Header } = Layout;

const HeaderComponent = () => {
  const router = useRouter();
  const { role, logout,user } = useAuth()
  const pathname = usePathname();
  const isTabletOrLess = useIsTabletOrLess(991);
  const { setLocale, locale } = useLocale();
  const intl = useIntl();
  const formattedName = useFormatName(user?.firstname ?? "", user?.lastname ?? "");
  const [openLang, setOpenLang] = useState(false);
  const dropdownRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const handleClickOutside = (e: MouseEvent) => {
      if (dropdownRef.current && !dropdownRef.current.contains(e.target as Node)) {
        setOpenLang(false);
      }
    };
    document.addEventListener("mousedown", handleClickOutside);
    return () => document.removeEventListener("mousedown", handleClickOutside);
  }, []);

  const onLogout = () => {
    try {
      logout();
      router.push('/signin');
    } catch (error) {
      console.error("Logout failed:", error);
    }
  };

  const menuItems = [
    ...(isTabletOrLess
      ? [
        {
          key: "accueil",
          label: <Link href="/dashboard/projects">{intl.formatMessage({ id: 'header.home' })} </Link>,
        },
      ]
      : []),
    {
      key: "mon-profile",
      label: (
        <Link href="/profile">
          {intl.formatMessage({ id: 'header.menu.profile' })}
        </Link>
      ),
    },
    {
      key: "gestion-Cohortes",
      label: (
        <Link href="/dashboard/projects/cohortes">
          {intl.formatMessage({
            id:
              role?.includes("ROLE_SUPERADMIN")
                ? "header.menu.superadmin.cohorte"
                : "header.menu.admin.cohorte",
          })}
        </Link>
      ),
       hideForAdmin: true,
    },
    {
      key: "gestion-Users",
      label: (
        <Link href="/dashboard/superAdmin/users">
          {intl.formatMessage({ id: 'header.menu.superadmin.users' })}
        </Link>
      ),
      onlyForSAdmin: true,
    },
    {
      key: "gestion-structures",
      label: (
        <Link href="/dashboard/superAdmin/attachmentStructure">
          {intl.formatMessage({ id: 'header.menu.superadmin.structure' })}
        </Link>
      ),
      onlyForSAdmin: true,
    },
    {
      key: "mes-Cohortes",
      label: (
        <Link href="/dashboard/projects/myCohorts">
          {intl.formatMessage({ id: 'header.menu.superadmin.mycohorte' })}
        </Link>
      ),
      onlyForAdmin: true,
    },
    {
      key: "logout",
      label: (
        <Link href="/" onClick={(e) => { e.preventDefault(); onLogout() }}>
          {intl.formatMessage({ id: 'header.menu.logout' })}
        </Link>
      ),
    },
  ];
  const isAdmin = role.includes("ROLE_ADMIN") && user?.isActiveAdmin;
  const filteredItems = menuItems
    .filter((item) => {
      if (item.onlyForSAdmin) return role?.includes("ROLE_SUPERADMIN");
      if (item.onlyForAdmin) {
        return isAdmin && !role.includes("ROLE_SUPERADMIN");
      }
      if (item.hideForAdmin) return (role.includes("ROLE_ADMIN") && !isAdmin) || !role.includes("ROLE_ADMIN");
      return true;
    })
    .map(({ onlyForSAdmin, onlyForAdmin, ...validItem }) => validItem);
  
  return (
    <Header className="header" >
      <h1 className="visually-hidden text-white">PDAD</h1>
      {/* Left side content */}
      <div className="header__left">
        {/* Si user est connecté*/}
        {!isPublicRoute(pathname) && (
          <div className=" d-flex align-items-center">
            <Link href="/dashboard/projects" className="text-white fs-14 fs-md-16">
              <HomeOutlined className="me-1" /> <span> {intl.formatMessage({ id: 'header.home' })}</span>
            </Link>
          </div>

        )}
      </div>
      {/* TITLE */}
      <span className="header__title d-md-block">
        {intl.formatMessage({ id: 'login.portalTitle' })}
      </span>

      {/* Right: Flags + user */}
      <div className="header__right">
        <div className="language-dropdown" ref={dropdownRef}>
          <Button
            type="text"
            className="language-dropdown__trigger p-0 h-auto"
            onClick={() => setOpenLang(!openLang)}
          >
            <Image
              src={locale === "fr" ? "/assets/images/france-flag.jpg" : "/assets/images/britsh-flag.jpg"}
              alt={locale}
              width={locale === "fr" ? 26 : 28}
              height={16}
            />
            <span className="text-white fw-bolder fs-6">{locale.toUpperCase()}</span>
          </Button>

          {openLang && (
            <div className="language-dropdown__menu">
              <Button
                type="text"
                className="language-dropdown__item"
                onClick={() => {
                  setLocale("en");
                  setOpenLang(false);
                }}
              >
                <Image src="/assets/images/britsh-flag.jpg" alt="EN" width={22} height={16} />
                <span className="fw-bolder">EN</span>
              </Button>

              <Button
                type="text"
                className="language-dropdown__item"
                onClick={() => {
                  setLocale("fr");
                  setOpenLang(false);
                }}
              >
                <Image src="/assets/images/france-flag.jpg" alt="FR" width={22} height={16} />
                <span className="fw-bolder">FR</span>
              </Button>
            </div>
          )}
        </div>

        {!isPublicRoute(pathname) && (
          <Dropdown menu={{ items: filteredItems }} trigger={["click"]}>
            <div className="user-dropdown">
              <span className="user-dropdown__name fs-14 fs-md-16">
                {formattedName}
              </span>
              <MenuOutlined className="user-dropdown__menu" />
            </div>
          </Dropdown>
        )}
      </div>
    </Header>

  );
}

export default HeaderComponent;