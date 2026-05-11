'use client';

import { useEffect, useRef } from 'react';
import { useRouter, useSearchParams } from 'next/navigation';
import { useMutation } from '@tanstack/react-query';
import { useAuth } from '@/contexts/AuthContext';
import { validateEmail } from '@/services/user';
import { message, Spin } from 'antd';

const ValidateEmail = () => {
  const router = useRouter();
  const searchParams = useSearchParams();
  const { logout } = useAuth();
  const hasRunRef = useRef(false);

  const { mutate } = useMutation({
    mutationFn: validateEmail,
    onSuccess: (rep) => {
      message.success(rep?.message ?? 'Email validé avec succès.');
      logout();
    },
    onError: (error: any) => {
      message.error(error?.response?.data?.message ?? 'Token expiré !');
      router.replace('/dashboard/projects');
    },
  });

  useEffect(() => {
    if (hasRunRef.current) return;
    hasRunRef.current = true;

    const token = searchParams.get('token');
    if (token) {
      mutate(token);
    } else {
      router.replace('/signin');
    }
  }, [mutate, router, searchParams]);

  return (
    <div className="d-flex justify-content-center p-5">
      <Spin />
    </div>
  );
};

export default ValidateEmail;
