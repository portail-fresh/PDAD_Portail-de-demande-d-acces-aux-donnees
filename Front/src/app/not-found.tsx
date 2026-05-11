
'use client';

import Image from 'next/image';
import { useRouter } from 'next/navigation';
import { Button } from "antd";
export default function NotFound() {
  const router = useRouter();

  return (
    <div className="notfound-container">
      <div className="notfound-content">
        <Image
          src="/assets/images/notfound.png"
          alt="404 Not Found"
          width={200}
          height={200}
          className="notfound-image"
        />
        <h1 className="notfound-title">Oups... 404 Not Found</h1>
        <p className="notfound-text">
          La page que vous cherchez n’existe pas ou a été déplacée.
        </p>
        <Button  type="primary"  onClick={() => router.push('/dashboard/projects')}>
          Retour à l'accueil
        </Button>
      </div>
    </div>
  );
}
