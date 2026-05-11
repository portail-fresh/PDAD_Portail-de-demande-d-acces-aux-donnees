'use client';

import StepsItems from '@/components/stepsItems';
import { Divider, Layout } from 'antd';
import Image from 'next/image';
import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { useIntl } from 'react-intl';

const { Footer } = Layout;

function FooterApp() {
  const intl = useIntl();
  const pathname = usePathname();

  const hideRepublicLogo =
    pathname === '/signupsuccess' || pathname === '/activation-account';

  return (
    <>
      {pathname === '/dashboard/projects' && (
        <div className="px-4 bg-light-custom">
          <StepsItems />
        </div>
      )}

      <Footer className="footer">
        <div className="footer__topBand">
          <div className='container mb-0 mt-0'>
            <div className="footer__container">
              <div className="footer__topRow">
                <div className="footer__leftLogos">

                  {!hideRepublicLogo && (
                    <div className="footer__logoRepublique">
                      <Image
                        src="/assets/images/francerepubliqueblancbackround.png"
                        alt="République Française"
                        width={110}
                        height={70}
                      />
                    </div>
                  )}
                  <div className="footer__logoFresh">
                    <Link href="https://portail-fresh.fr" target="_blank" className='color-white'>
                      <Image
                        className='color-white'
                        src="/assets/images/freshblancbackground.png"
                        alt="FReSH"
                        width={140}
                        height={70}
                      />
                    </Link>
                  </div>

                </div>
                <div className="footer__leftLogos">
                  <div className="footer__partner">
                    <div className="footer__partnerLabel">
                      <span className="footer__partnerBar" />
                      <span className='fs-6'>{intl.formatMessage({ id: 'footer.pilotedBy' })}</span>
                    </div>
                    <div className="footer__partnerLogo">
                      <Image
                        src="/assets/images/insermblancbackground.webp"
                        alt="Inserm"
                        width={90}
                        height={40}
                        className='mt-2'
                      />
                    </div>
                  </div>

                  <div className="footer__partner">
                    <div className="footer__partnerLabel">
                      <span className="footer__partnerBar" />
                      <span className='fs-6'>{intl.formatMessage({ id: 'footer.fundedBy' })}</span>
                    </div>
                      <div className="footer__partnerLogo">
                        <Image
                          src="/assets/images/france2030-removebg-preview.png"
                          alt="France 2030"
                          width={70}
                          height={70}
                          className="filter-white"
                        />
                      </div>
                  </div>

                  <div className="footer__partner">
                    <div className="footer__partnerLabel">
                      <span className="footer__partnerBar" />
                      <span className='fs-6'>{intl.formatMessage({ id: 'footer.inAssociationWith' })}</span>
                    </div>
                    <div className="footer__partnerLogo"> 
                      <Link href="https://francecohortes.org" target="_blank" className='color-white'>
                        <Image
                          src="/assets/images/FC-Logo-blanc-RVB.svg" 
                          alt="France Cohortes"
                          width={125}
                          height={50}
                        />
                      </Link>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div className="footer__linksBand">
          <div className="footer__container">
            <nav className="footer__linksRow" aria-label="Footer">
              <a href="/accessibility" className="footer__link" target="_blank" rel="noreferrer">
                {intl.formatMessage({ id: 'footer.accessibility' })}
              </a>
              <Divider type="vertical" className='dividerlinks' />
              <a href="/termsOfUse" className="footer__link" target="_blank" rel="noreferrer">
                {intl.formatMessage({ id: 'footer.terms' })}
              </a>
              <Divider type="vertical" className='dividerlinks' />
              <a href="/contact" className="footer__link">
                {intl.formatMessage({ id: 'footer.contact' })}
              </a>
            </nav>
          </div>
        </div>
        
      </Footer>
    </>
  );
}

export default FooterApp;
