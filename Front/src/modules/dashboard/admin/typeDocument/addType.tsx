"use client";

import { customizeRequiredMark } from "@/Idev/helpers/commun";
import { addTypeDocument, updateTypeDocument } from "@/services/typeDocument";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { Modal, Form, Input, message, Button } from "antd";
import { useEffect } from "react";
import { useIntl } from "react-intl";

export interface TypeDocument {
  id?: string;
  label?: string;
  description?: string;
  cohortId?: string;
}

interface AddTypeModalProps {
  visible: boolean;
  cohortId?: string;
  onClose: () => void;
  typeToEdit?: TypeDocument | null;
}

const AddTypeModal: React.FC<AddTypeModalProps> = ({
  visible,
  onClose,
  typeToEdit,
  cohortId
}) => {
  const [form] = Form.useForm();
  const queryClient = useQueryClient();
  const intl = useIntl();
  const { mutate: submitDocument, isPending } = useMutation({
    mutationFn: async (data: any) => {
      if (typeToEdit) {
        return updateTypeDocument(typeToEdit.id, data);
      } else {
        return addTypeDocument(data);
      }
    },
    onSuccess: (response: any) => {
      message.success(response.message);
      queryClient.invalidateQueries({ queryKey: ["listtypedocument"] });
      form.resetFields();
      onClose();
    },
    onError: (error: any) => {
      message.error(error?.response?.data?.message);
    },
  });


  useEffect(() => {
    if (typeToEdit) {
      form.setFieldsValue(typeToEdit);
    } else {
      form.resetFields();
    }
  }, [typeToEdit, form]);

  const onFinish = (values: any) => {
    const payload = {
      ...values,
      cohortId: Number(cohortId),
    }
    submitDocument(payload);
  };

  return (
    <Modal
      closable={true}
      maskClosable={true}
      footer={null}
      title={
        typeToEdit
          ? intl.formatMessage({ id: "typesdocument.modalform.title.edit" })
          : intl.formatMessage({ id: "typesdocument.modalform.title.add" })
      }
      open={visible}
      onCancel={() => {
        onClose();
        form.resetFields();
      }}
      confirmLoading={isPending}
      onOk={() => form.submit()}
      okText={
        typeToEdit
          ? intl.formatMessage({ id: "typesdocument.modalform.ok.edit" })
          : intl.formatMessage({ id: "typesdocument.modalform.ok.add" })
      }
      cancelText={intl.formatMessage({ id: "typesdocument.modaldelete.cancel" })}

    >
      <Form requiredMark={customizeRequiredMark} layout="vertical" form={form} onFinish={onFinish}>
        <Form.Item
          label={intl.formatMessage({ id: "typesdocument.modalform.label" })}
          name="label"
          rules={[{ required: true, message: intl.formatMessage({ id: "typesdocument.modalform.label.required" }) }]}
        >
          <Input placeholder={intl.formatMessage({ id: "typesdocument.modalform.label.placeholder" })} />
        </Form.Item>

        <Form.Item
          label={intl.formatMessage({ id: "typesdocument.modalform.description" })}
          name="description"
          rules={[{ required: true, message: intl.formatMessage({ id: "typesdocument.modalform.description.required" }) }]}
        >
          <Input placeholder={intl.formatMessage({ id: "typesdocument.modalform.description.placeholder" })} />
        </Form.Item>
        <div className="d-flex justify-content-center gap-2 mt-3">
          <Button
            onClick={() => {
              form.resetFields();
              onClose();
            }}
          >
            {intl.formatMessage({ id: "categorieList.modaladdedit.button.cancel" })}
          </Button>
          <Button
            type="primary"
            className="standard-button"
            htmlType="submit" 
            loading={isPending}
          >
            {typeToEdit
              ? intl.formatMessage({ id: "cohortDetails.button.edit" })
              : intl.formatMessage({ id: "adminList.modaladdedit.button.submit" })}
          </Button>
        </div>
      </Form>
    </Modal>
  );
};

export default AddTypeModal;
