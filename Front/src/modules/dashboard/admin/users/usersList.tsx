'use client';

import {  useSearchParams } from 'next/navigation';
import { useEffect, useMemo, useState } from 'react';

import OperatorList from './operatorList';
interface UsersListProps {
  cohortId?: string;}
const UsersList : React.FC<UsersListProps> = ({
  cohortId,
}) => {
  const searchParams = useSearchParams();

  const initialTab = useMemo(() => searchParams.get('tab') || '1', [searchParams]);
  const [activeTab, setActiveTab] = useState(initialTab);

  useEffect(() => {
    const currentTab = searchParams.get('tab') || '1';
    if (currentTab !== activeTab) {
      setActiveTab(currentTab);
    }
  }, [searchParams , activeTab]);
  return (
    <>
      <OperatorList cohortId={cohortId} />
    </>
  );
};

export default UsersList;
