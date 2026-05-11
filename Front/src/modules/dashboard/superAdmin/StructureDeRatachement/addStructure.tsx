"use client";

import { customizeRequiredMark } from "@/Idev/helpers/commun";
import { upsertStructure } from "@/services/affiliatedStructure";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { Modal, Form, Input, message, Typography, Button } from "antd";
import { useEffect } from "react";
import { useIntl } from "react-intl";

interface AddStructureModalProps {
  visible: boolean;
  onClose: () => void;
  structureToEdit?: any | null;
}

const { Title } = Typography;

const AddStructureModal: React.FC<AddStructureModalProps> = ({
  visible,
  onClose,
  structureToEdit,
}) => {
  const [form] = Form.useForm();
  const queryClient = useQueryClient();
  const intl = useIntl();

  const { mutate, isPending } = useMutation({
    mutationFn: async (data: any) => {
      return upsertStructure(data, structureToEdit?.id);
    },
    onSuccess: (suc) => {
      message.success(suc?.message);
      queryClient.invalidateQueries({ queryKey: ["listStructure"] });
      form.resetFields();
      onClose();
    },
    onError: (error: any) => {
      message.error(error?.response?.data?.message);
    },
  });

  const onFinish = (values: any) => {
    mutate(values);
  };

  useEffect(() => {
    if (!visible) return;

    if (structureToEdit) {
      form.setFieldsValue({
        designation: structureToEdit.designation || "",
        description: structureToEdit.description || "",
      });
    } else {
      form.resetFields();
    }
  }, [visible, structureToEdit]);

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
        {structureToEdit ? intl.formatMessage({ id: 'structureList.modaladdedit.titleedit' }) : intl.formatMessage({ id: 'structureList.modaladdedit.titleadd' })}
      </Title>
      <Form requiredMark={customizeRequiredMark} layout="vertical" form={form} onFinish={onFinish}>
        <Form.Item
          label={intl.formatMessage({ id: 'structureList.modaladdedit.label.name' })}
          name="designation"
          rules={[
            { required: true, message: intl.formatMessage({ id: 'structureList.modaladdedit.required.name' }) }
          ]}
        >
          <Input placeholder={intl.formatMessage({ id: 'structureList.modaladdedit.placeholder.name' })} />
        </Form.Item>
        <Form.Item
          label={intl.formatMessage({ id: 'structureList.modaladdedit.label.description' })}
          name="description"
          rules={[{ required: true, message: intl.formatMessage({ id: 'structureList.modaladdedit.required.description' }) }]}
        >
          <Input placeholder={intl.formatMessage({ id: 'structureList.modaladdedit.label.description' })} />
        </Form.Item>
        <div className="d-flex justify-content-center gap-2 mt-3">
          <Button onClick={onClose}>{intl.formatMessage({ id: 'structureList.modaladdedit.button.cancel' })}</Button>
          <Button
            type="primary"
            className="standard-button"
            onClick={form.submit}
            loading={isPending}
          >
            {structureToEdit ? intl.formatMessage({ id: 'structureList.modaladdedit.button.submit.edit' }) : intl.formatMessage({ id: 'structureList.modaladdedit.button.submit.add' })}
          </Button>
        </div>
      </Form>
    </Modal>
  );
};

export default AddStructureModal;
