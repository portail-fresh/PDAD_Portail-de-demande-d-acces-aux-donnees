"use client";

import { customizeRequiredMark } from "@/Idev/helpers/commun";
import { addCategorie, updateCategorie } from "@/services/categorie";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { Modal, Form, Input, message, Typography, Button } from "antd";
import { useEffect } from "react";
import { useIntl } from "react-intl";

interface AddCategorieModalProps {
  visible: boolean;
  onClose: () => void;
  categorieToEdit?: any | null;
  cohorteId?: string;
}

const { Title } = Typography;

const AddCategorieModal: React.FC<AddCategorieModalProps> = ({
  visible,
  onClose,
  categorieToEdit,
  cohorteId,
}) => {
  const [form] = Form.useForm();
  const queryClient = useQueryClient();
  const intl = useIntl();
  const { mutate, isPending } = useMutation({
    mutationFn: async (data: any) => {
      if (categorieToEdit) {
        return updateCategorie(categorieToEdit.id, data);
      } else {
        return addCategorie(data);
      }
    },
    onSuccess: () => {
      message.success(
        intl.formatMessage({
          id: categorieToEdit ? "categorieList.message.success.edit" : "categorieList.message.success.add",
        })
      );
      queryClient.invalidateQueries({ queryKey: ["listcategory"] });
      form.resetFields();
      onClose();
    },
    onError: (error: any) => {
      message.error(error.response.data.message);
    },
  });

  const onFinish = (values: any) => {
    const payload = {
      ...values,
      cohortId: Number(cohorteId),
    };
    mutate(payload);
  };


  useEffect(() => {
    if (!visible) return;

    if (categorieToEdit) {
      form.setFieldsValue({
        name: categorieToEdit.name || "",
        description: categorieToEdit.description || "",
      });
    } else {
      form.resetFields();
    }
  }, [visible, categorieToEdit]);

  return (
    <Modal
      closable={true}
      maskClosable={true}
      open={visible}
      confirmLoading={isPending}
      footer={null}
      onCancel={() => {
        onClose();
        form.resetFields();
      }}
    >
      <Title level={2}>
        {categorieToEdit ? intl.formatMessage({ id: 'categorieList.modaladdedit.titleedit' }) : intl.formatMessage({ id: 'categorieList.modaladdedit.titleadd' })}
      </Title>
      <Form requiredMark={customizeRequiredMark} layout="vertical" form={form} onFinish={onFinish}>
        <Form.Item
          label={intl.formatMessage({ id: 'categorieList.modaladdedit.label.name' })}
          name="name"
          rules={[{ required: true, message: intl.formatMessage({ id: 'categorieList.modaladdedit.required.name' }) }]}
        >
          <Input placeholder={intl.formatMessage({ id: 'categorieList.modaladdedit.placeholder.name' })} />
        </Form.Item>
        <Form.Item
          label={intl.formatMessage({ id: 'categorieList.modaladdedit.label.description' })}
          name="description"
        >
          <Input placeholder={intl.formatMessage({ id: 'categorieList.modaladdedit.placeholder.description' })} />
        </Form.Item>
        <div className="d-flex justify-content-center gap-2 mt-3">
          <Button onClick={onClose}>{intl.formatMessage({ id: 'categorieList.modaladdedit.button.cancel' })}</Button>
          <Button
            type="primary"
            className="standard-button"
            htmlType="submit"
            loading={isPending}
          >
            {categorieToEdit ? intl.formatMessage({ id: 'categorieList.modaladdedit.button.submit.edit' }) : intl.formatMessage({ id: 'categorieList.modaladdedit.button.submit.add' })}
          </Button>
        </div>
      </Form>
    </Modal>
  );
};

export default AddCategorieModal;
