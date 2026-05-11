import { Layout, Button } from 'antd';
import { UpOutlined } from '@ant-design/icons';
import FooterApp from './Footer';
import HeaderComponent from './Header';
import { useEffect, useState } from 'react';

const { Content } = Layout;

function AppLayout({ children }: any) {
  const [showScrollTop, setShowScrollTop] = useState(false);

  useEffect(() => {
    const handleScroll = () => {
      setShowScrollTop(window.scrollY > 300);
    };

    window.addEventListener("scroll", handleScroll);
    return () => window.removeEventListener("scroll", handleScroll);
  }, []);

  return (
    <Layout className='bg-white min-vh-100 position-relative' >
      <HeaderComponent />
      <Content className="container">
        <div className="mx-3">
          {children}
        </div>
      </Content>
      <FooterApp />

      {showScrollTop && (
        <Button
          shape="circle"
          size="large"
          className="scroll-top-btn"
          icon={<span className="fs-5"><UpOutlined /></span>}
          onClick={() => window.scrollTo({ top: 0, behavior: 'smooth' })}
        />
      )}
    </Layout>
  );
}

export default AppLayout;
