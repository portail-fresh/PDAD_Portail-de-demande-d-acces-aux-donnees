'use client'

import StepsDemande from '@/components/StepsDemande';
import { useAuth } from '@/contexts/AuthContext';
import Project from '@/modules/dashboard/projects';

export default function StepProject({ params }: any) {
  const applicationId = params.slug;
  const {user} = useAuth();
  return (
    <>
      <StepsDemande step={params.step} applicationId={applicationId} />
      <Project params={params} applicationId={applicationId} step={params.step} roles={user?.roles}/>
    </>
  )
}