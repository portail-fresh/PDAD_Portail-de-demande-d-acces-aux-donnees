"use client";

import { customizeRequiredMark } from "@/Idev/helpers/commun";
import { addCohort, updateCohort } from "@/services/cohorte";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import {
  Button,
  Form,
  Input,
  message,
  Modal,
  Select,
  Typography,
  Upload,
} from "antd";
import dynamic from "next/dynamic";
import { useEffect, useState } from "react";
import { useIntl } from "react-intl";
import Image from "next/image";
const CkeditorComponent = dynamic(
  () => import("@/Idev/components/TextEditor/ckeditor"),
  { ssr: false }
);

const { Option } = Select;
const { Title } = Typography;

const AddCohorteModal: React.FC<AddCohorteModalProps> = ({
  visible,
  onClose,
  admins = [],
  cohorteToEdit = null,
  imgofcohorttoedit = null,
}) => {
  const [form] = Form.useForm();
  const queryClient = useQueryClient();
  const [fileList, setFileList] = useState<any[]>([]);
  const [previewImage, setPreviewImage] = useState<string | null>(null);
  const [evaluationText, setEvaluationText] = useState('');
  const intl = useIntl();
  const [responsableSearchtag, setResponsableSearchtag] = useState("");


  const { mutate: submitCohort } = useMutation({
    mutationFn: async (data: any) => {
      if (cohorteToEdit) {
        return updateCohort(cohorteToEdit.id, data);
      } else {
        return addCohort(data);
      }
    },
    onSuccess: () => {
      intl.formatMessage({
        id: cohorteToEdit
          ? "cohortList.message.success.edit"
          : "cohortList.message.success.add",
      })
      queryClient.invalidateQueries({ queryKey: ["cohortes"] });
      queryClient.invalidateQueries({ queryKey: ["cohortDetails"] });
      form.resetFields();
      onClose();
    },
    onError: (error: any) => {
      message.error(error.response.data.message);
    },
  });

  useEffect(() => {
    if (visible && cohorteToEdit) {
      form.setFieldsValue({
        name: cohorteToEdit.name,
        description: cohorteToEdit.description,
        acronym: cohorteToEdit.acronym,
        userIds: cohorteToEdit.administrators.map((a: any) => a.id),
        themeIds: cohorteToEdit.themes.map((t: any) => t.id),
        responsable: cohorteToEdit.responsable
          ? cohorteToEdit.responsable.split(";").map((r: string) => r.trim())
          : [],
        webSite: cohorteToEdit.WebSite,
      });

      if (cohorteToEdit.filenamePath) {
        const fullImageUrl = `${imgofcohorttoedit}`;
        setFileList([
          {
            uid: "-1",
            name: "cohorte-image.jpg",
            status: "done",
            url: fullImageUrl,
          },
        ]);
      } else {
        setFileList([]);
      }
    } else if (visible) {
      form.resetFields();
      setFileList([]);
    }
  }, [visible, cohorteToEdit, form]);


  const onFinish = async (values: any) => {
    const formData = new FormData();
    formData.append("name", values.name || "");
    formData.append("acronym", values.acronym || "");
    formData.append("description", values.description || "");
    if (values.userIds?.length) {
      formData.append("userIds", values.userIds.join(","));
    }

    if (values.themeIds?.length) {
      formData.append("themeIds", values.themeIds.join(","));
    }
    if (fileList[0]) formData.append("document", fileList[0].originFileObj);
    formData.append("responsable", values.responsable ? values.responsable.join(",") : "");
    formData.append("webSite", values.webSite || "");
    if (!fileList.length) formData.append("isDelete", "true");
    submitCohort(formData);
  };

  return (
    <Modal
      closable={true}
      maskClosable={true}
      open={visible}
      onCancel={onClose}
      centered
      width={'70%'}
      footer={null}
    >
      <Title level={2}>
        {cohorteToEdit ? intl.formatMessage({ id: 'cohortList.modaladdedit.titleedit' }) : intl.formatMessage({ id: 'cohortList.modaladdedit.titleadd' })}
      </Title>

      <Form requiredMark={customizeRequiredMark} form={form} layout="vertical" onFinish={onFinish}>
        <Form.Item label={intl.formatMessage({ id: 'cohortList.modaladdedit.placeholder.image' })} >
          <Upload
            listType="picture-card"
            fileList={fileList}
            onChange={({ fileList }) => setFileList(fileList)}
            onPreview={(file) => {
              setPreviewImage(file.thumbUrl || file.url || "");
            }}
            beforeUpload={() => false}
            accept="image/*"
          >
            {fileList.length >= 1 ? null : intl.formatMessage({ id: 'cohortList.modaladdedit.placeholder.Upload' })}
          </Upload>
        </Form.Item>

        <Form.Item
          name="name"
          label={intl.formatMessage({ id: 'cohortList.modaladdedit.placeholder.name' })}
          rules={[{ required: true, message: intl.formatMessage({ id: 'cohortList.modaladdedit.placeholder.name' }) }]}
        >
          <Input placeholder={intl.formatMessage({ id: 'cohortList.modaladdedit.name.required' })} />
        </Form.Item>

        <Form.Item
          name="acronym"
          label={intl.formatMessage({ id: 'cohortList.modaladdedit.placeholder.acronym' })}
        >
          <Input placeholder={intl.formatMessage({ id: 'cohortList.modaladdedit.placeholder.acronym' })} />
        </Form.Item>

        <Form.Item name="description" label="Description">
          <CkeditorComponent
            value={evaluationText}
            onChange={setEvaluationText}
            showToolbar={true}
            hideToolbarToggleButton={true}
            maxLength={4000}
          />
        </Form.Item>

        <Form.Item
          name="responsable"
          label={
            <div className="form-label-with-helper">
              <div>
                {intl.formatMessage({
                  id: 'cohortList.modaladdedit.label.responsableTraitement',
                })}
              </div>
              <div className="form-label-helper">
                {intl.formatMessage({
                  id: 'cohortList.modaladdedit.helper.responsableTraitement',
                })}
              </div>
            </div>
          }
        >
          <Select
            mode="tags"
            tokenSeparators={[',', ';']}
            placeholder={intl.formatMessage({ id: 'cohortList.modaladdedit.placeholder.responsableTraitement' })}
            searchValue={responsableSearchtag}
            allowClear
            onSearch={(val) => setResponsableSearchtag(val)}
            onInputKeyDown={(e) => {
              if (e.key === "Enter" && !responsableSearchtag.trim()) {
                e.preventDefault(); 
                e.stopPropagation();
              }
            }}
            onChange={() => {
              setResponsableSearchtag("");
            }}
          />
        </Form.Item>


        <Form.Item
          name="webSite"
          label={intl.formatMessage({ id: 'cohortList.modaladdedit.label.webSite' })}
          rules={[
            {
              type: "url",
              message: intl.formatMessage({ id: 'cohortList.modaladdedit.messagerule.webSite' }),
            },
          ]}
        >
          <Input placeholder={intl.formatMessage({ id: 'cohortList.modaladdedit.placeholder.webSite' })} />
        </Form.Item>


        <Form.Item name="userIds" label={intl.formatMessage({ id: 'cohortList.modaladdedit.label.admins' })}>
          <Select
            mode="multiple"
            placeholder={intl.formatMessage({ id: 'cohortList.modaladdedit.placeholder.admins' })}
            allowClear
            optionFilterProp="children"
          >
            {admins.map((admin) => (
              <Option key={admin.id} value={admin.id}>
                {admin.firstname} {admin.lastname}
              </Option>
            ))}
          </Select>
        </Form.Item>
      </Form>
      <div className="d-flex justify-content-center gap-2 mt-3">
        <Button onClick={onClose}>{intl.formatMessage({ id: 'categorieList.modaladdedit.button.cancel' })}</Button>
        <Button
          type="primary"
          className="standard-button"
          onClick={form.submit}
        >
          {cohorteToEdit ? intl.formatMessage({ id: 'categorieList.modaladdedit.button.submit.edit' }) : intl.formatMessage({ id: 'categorieList.modaladdedit.button.submit.add' })}
        </Button>
      </div>
      <Modal
        open={!!previewImage}
        footer={null}
        onCancel={() => setPreviewImage(null)}
      >
        <Image 
        src={previewImage || ""}
        alt="Prévisualisation"
        className="w_100"
        width={200}
        height={200}
        />
      </Modal>
    </Modal>
  );
};

export default AddCohorteModal;
